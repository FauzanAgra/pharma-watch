import { Head, Link, useForm, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    CheckCircle2,
    FileImage,
    Plus,
    Sparkles,
    Trash2,
    Upload,
} from 'lucide-react';
import { useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import {
    checkPrice as receivingCheckPrice,
    create as receivingCreate,
    index as receivingIndex,
    ocrScan as receivingOcrScan,
    store as receivingStore,
} from '@/routes/receiving';

type SupplierOption = {
    id: number;
    code: string;
    name: string;
    return_window_days: number;
};

type MedicineOption = {
    id: number;
    sku: string;
    name: string;
    base_unit: string;
    default_location_id: number | null;
    last_unit_price: number | null;
};

type LocationOption = {
    id: number;
    code: string;
    name: string;
    zone: string;
};

type SampleInfo = {
    id: string;
    label: string;
    supplier_name: string;
    items_count: number;
    highlight: string;
};

type PriceCheckResult = {
    has_previous: boolean;
    previous_unit_price: number | null;
    price_change_pct: number | null;
    is_spike: boolean;
    threshold_pct: number;
};

type ReceivingItemRow = {
    medicine_id: number | '';
    batch_number: string;
    expired_at: string;
    qty: number;
    unit_price: number;
    storage_location_id: number | '';
    raw_name?: string;
    confidence?: number | null;
    needs_review?: boolean;
    price_check?: PriceCheckResult | null;
};

type Props = {
    suppliers: SupplierOption[];
    medicines: MedicineOption[];
    locations: LocationOption[];
    samples: SampleInfo[];
    priceSpikeThreshold: number;
};

function formatRp(value: number): string {
    return 'Rp ' + Math.round(value).toLocaleString('id-ID');
}

function getCsrfToken(): string {
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

function daysUntilDate(dateStr: string): number | null {
    if (!dateStr) {
        return null;
    }
    const target = new Date(dateStr + 'T00:00:00');
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    return Math.round(
        (target.getTime() - today.getTime()) / (1000 * 60 * 60 * 24),
    );
}

export default function ReceivingCreate({
    suppliers,
    medicines,
    locations,
    samples,
    priceSpikeThreshold,
}: Props) {
    const { auth } = usePage().props;
    const fileInputRef = useRef<HTMLInputElement | null>(null);

    const todayStr = new Date().toISOString().slice(0, 10);
    const defaultExpStr = new Date(Date.now() + 365 * 24 * 60 * 60 * 1000)
        .toISOString()
        .slice(0, 10);

    const emptyRow = (): ReceivingItemRow => ({
        medicine_id: medicines[0]?.id ?? '',
        batch_number: '',
        expired_at: defaultExpStr,
        qty: 10,
        unit_price: medicines[0]?.last_unit_price ?? 10000,
        storage_location_id:
            medicines[0]?.default_location_id ?? locations[0]?.id ?? '',
        confidence: null,
        needs_review: false,
        price_check: null,
    });

    const form = useForm<{
        supplier_id: number | '';
        invoice_number: string;
        invoice_date: string;
        input_method: 'manual' | 'ai_ocr' | 'demo_sample';
        temp_invoice_path: string | null;
        ocr_metadata: {
            source: string;
            sample_id: string | null;
            overall_confidence: number | null;
            lines_extracted: number;
        } | null;
        notes: string;
        items: ReceivingItemRow[];
    }>({
        supplier_id: suppliers[0]?.id ?? '',
        invoice_number: '',
        invoice_date: todayStr,
        input_method: 'manual',
        temp_invoice_path: null,
        ocr_metadata: null,
        notes: '',
        items: [emptyRow()],
    });

    const [scanning, setScanning] = useState(false);
    const [activeSampleId, setActiveSampleId] = useState<string | null>(null);
    const [previewUrl, setPreviewUrl] = useState<string | null>(null);
    const [fallbackNotice, setFallbackNotice] = useState<string | null>(null);
    const [ocrConfidence, setOcrConfidence] = useState<number | null>(null);
    const [hoveredRow, setHoveredRow] = useState<number | null>(null);
    const [zoom, setZoom] = useState<number>(1);

    const checkPriceForRow = async (
        rowIndex: number,
        medicineId: number,
        unitPrice: number,
    ) => {
        try {
            const res = await fetch(receivingCheckPrice.url(), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({
                    medicine_id: medicineId,
                    unit_price: unitPrice,
                }),
            });
            if (!res.ok) {
                return;
            }
            const data: PriceCheckResult = await res.json();
            form.setData((prev) => {
                const nextItems = [...prev.items];
                if (nextItems[rowIndex]) {
                    nextItems[rowIndex] = {
                        ...nextItems[rowIndex],
                        price_check: data,
                    };
                }
                return { ...prev, items: nextItems };
            });
        } catch {
            // Ignore transient network errors; server always validates on submit
        }
    };

    const runOcrScan = async (payload: {
        sampleId?: string;
        file?: File;
    }) => {
        setScanning(true);
        setFallbackNotice(null);

        try {
            const body = new FormData();
            if (payload.sampleId) {
                body.append('sample_id', payload.sampleId);
            }
            if (payload.file) {
                body.append('invoice_file', payload.file);
            }

            const res = await fetch(receivingOcrScan.url(), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': getCsrfToken(),
                },
                body,
            });

            const data = await res.json();

            if (!res.ok) {
                setFallbackNotice(
                    data.message ??
                        'Gagal memindai berkas faktur. Pastikan format JPG/PNG/WEBP/PDF maks 5 MB.',
                );
                return;
            }

            if (data.preview_url) {
                setPreviewUrl(data.preview_url);
            }

            if (data.fallback) {
                setFallbackNotice(data.fallback_message);
                setActiveSampleId(null);
                setOcrConfidence(null);
                form.setData((prev) => ({
                    ...prev,
                    input_method: 'manual',
                    temp_invoice_path: data.temp_invoice_path ?? null,
                }));
                return;
            }

            setActiveSampleId(payload.sampleId ?? null);
            setOcrConfidence(
                typeof data.overall_confidence === 'number'
                    ? Math.round(data.overall_confidence * 100)
                    : null,
            );

            const extractedRows: ReceivingItemRow[] = (data.items ?? []).map(
                (item: {
                    matched_medicine_id: number | null;
                    raw_name?: string;
                    batch_number: string;
                    expired_at: string;
                    qty: number;
                    unit_price: number;
                    storage_location_id: number | null;
                    confidence?: number;
                    needs_review?: boolean;
                    price_check?: PriceCheckResult | null;
                }) => ({
                    medicine_id: item.matched_medicine_id ?? '',
                    raw_name: item.raw_name,
                    batch_number: item.batch_number ?? '',
                    expired_at: item.expired_at ?? defaultExpStr,
                    qty: Number(item.qty ?? 1),
                    unit_price: Number(item.unit_price ?? 0),
                    storage_location_id:
                        item.storage_location_id ?? locations[0]?.id ?? '',
                    confidence:
                        typeof item.confidence === 'number'
                            ? Math.round(item.confidence * 100)
                            : null,
                    needs_review: Boolean(item.needs_review),
                    price_check: item.price_check ?? null,
                }),
            );

            form.setData({
                supplier_id: data.supplier_id ?? suppliers[0]?.id ?? '',
                invoice_number: data.invoice_number ?? '',
                invoice_date: data.invoice_date ?? todayStr,
                input_method:
                    data.source === 'gemini_vision' ? 'ai_ocr' : 'demo_sample',
                temp_invoice_path: data.temp_invoice_path ?? null,
                ocr_metadata: {
                    source: data.source,
                    sample_id: data.sample_id ?? null,
                    overall_confidence: data.overall_confidence ?? null,
                    lines_extracted: extractedRows.length,
                },
                notes: data.supplier_guess
                    ? `Diekstrak dari faktur ${data.supplier_guess}`
                    : '',
                items: extractedRows.length > 0 ? extractedRows : [emptyRow()],
            });
        } catch {
            setFallbackNotice(
                'Terjadi kesalahan jaringan saat memindai faktur. Anda tetap bisa mengisi manual.',
            );
        } finally {
            setScanning(false);
        }
    };

    const updateRow = <K extends keyof ReceivingItemRow>(
        index: number,
        key: K,
        value: ReceivingItemRow[K],
    ) => {
        const nextItems = [...form.data.items];
        const row = { ...nextItems[index], [key]: value };

        if (key === 'medicine_id' && typeof value === 'number') {
            const med = medicines.find((m) => m.id === value);
            if (med) {
                if (med.default_location_id) {
                    row.storage_location_id = med.default_location_id;
                }
                if (med.last_unit_price !== null) {
                    row.unit_price = med.last_unit_price;
                }
            }
        }

        nextItems[index] = row;
        form.setData('items', nextItems);

        if (
            (key === 'unit_price' || key === 'medicine_id') &&
            typeof row.medicine_id === 'number' &&
            row.medicine_id > 0
        ) {
            void checkPriceForRow(index, row.medicine_id, Number(row.unit_price));
        }
    };

    const addRow = () => {
        form.setData('items', [...form.data.items, emptyRow()]);
    };

    const removeRow = (index: number) => {
        if (form.data.items.length <= 1) {
            return;
        }
        form.setData(
            'items',
            form.data.items.filter((_, idx) => idx !== index),
        );
    };

    const resetManual = () => {
        setActiveSampleId(null);
        setPreviewUrl(null);
        setFallbackNotice(null);
        setOcrConfidence(null);
        form.clearErrors();
        form.setData({
            supplier_id: suppliers[0]?.id ?? '',
            invoice_number: '',
            invoice_date: todayStr,
            input_method: 'manual',
            temp_invoice_path: null,
            ocr_metadata: null,
            notes: '',
            items: [emptyRow()],
        });
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(receivingStore.url());
    };

    const grandTotal = form.data.items.reduce(
        (sum, item) => sum + Number(item.qty || 0) * Number(item.unit_price || 0),
        0,
    );

    const rowDiagnostics = form.data.items.map((item) => {
        const med = medicines.find((m) => m.id === item.medicine_id);
        let pct = item.price_check?.price_change_pct ?? null;
        let prevPrice = item.price_check?.previous_unit_price ?? med?.last_unit_price ?? null;
        if (pct === null && prevPrice && prevPrice > 0) {
            pct =
                Math.round(
                    ((Number(item.unit_price) - prevPrice) / prevPrice) * 10000,
                ) / 100;
        }
        const isSpike =
            item.price_check?.is_spike ??
            (pct !== null && pct > priceSpikeThreshold);
        const expDays = daysUntilDate(item.expired_at);
        const isShortDated = expDays !== null && expDays <= 180;
        const needsReview =
            Boolean(item.needs_review) ||
            isSpike ||
            isShortDated ||
            (item.confidence !== null &&
                item.confidence !== undefined &&
                item.confidence < 85);

        return { med, pct, prevPrice, isSpike, expDays, isShortDated, needsReview };
    });

    const spikeCount = rowDiagnostics.filter((d) => d.isSpike).length;
    const reviewCount = rowDiagnostics.filter((d) => d.needsReview).length;
    const verifiedCount = form.data.items.length - reviewCount;

    const getFieldError = (key: string): string | undefined => {
        return (form.errors as Record<string, string | undefined>)[key];
    };

    return (
        <>
            <Head title="Penerimaan Faktur & AI Scan" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-col gap-4 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="flex items-center gap-3">
                        <Button variant="outline" size="sm" asChild>
                            <Link href={receivingIndex()}>
                                <ArrowLeft className="size-4" />
                                Riwayat
                            </Link>
                        </Button>
                        <div>
                            <h1 className="text-xl font-bold tracking-tight text-foreground">
                                Penerimaan Barang &amp; Hybrid AI Scan Faktur
                            </h1>
                            <p className="text-xs text-muted-foreground">
                                Split-View verifikasi faktur PBF dengan deteksi
                                otomatis lonjakan harga (&gt;
                                {priceSpikeThreshold}%) dan alokasi rak
                            </p>
                        </div>
                    </div>

                    <div className="flex items-center gap-2">
                        <input
                            ref={fileInputRef}
                            type="file"
                            accept=".jpg,.jpeg,.png,.webp,.pdf"
                            className="hidden"
                            onChange={(e) => {
                                const file = e.target.files?.[0];
                                if (file) {
                                    void runOcrScan({ file });
                                }
                                e.target.value = '';
                            }}
                        />
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            disabled={scanning}
                            onClick={() => fileInputRef.current?.click()}
                            data-test="upload-invoice-btn"
                        >
                            {scanning ? (
                                <Spinner className="size-3.5" />
                            ) : (
                                <Upload className="size-3.5" />
                            )}
                            Upload Foto / PDF Faktur
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            onClick={resetManual}
                        >
                            Reset Manual
                        </Button>
                    </div>
                </div>

                {/* Hybrid Demo Sample Bar */}
                <div className="flex flex-wrap items-center justify-between gap-3 rounded-[10px] border border-border bg-card px-4 py-3">
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="inline-flex items-center gap-1.5 text-xs font-semibold text-foreground">
                            <Sparkles className="size-3.5 text-primary" />
                            Coba Contoh Faktur AI (Hybrid Demo):
                        </span>
                        {samples.map((s) => (
                            <Button
                                key={s.id}
                                type="button"
                                size="sm"
                                disabled={scanning}
                                variant={
                                    activeSampleId === s.id
                                        ? 'default'
                                        : 'outline'
                                }
                                onClick={() =>
                                    void runOcrScan({ sampleId: s.id })
                                }
                                title={s.highlight}
                                data-test={`sample-btn-${s.id}`}
                            >
                                {s.label}
                            </Button>
                        ))}
                    </div>
                    <span className="text-xs text-muted-foreground">
                        Penginput:{' '}
                        <strong className="text-foreground">
                            {auth.user.name}
                        </strong>
                    </span>
                </div>

                {fallbackNotice && (
                    <div className="flex items-start gap-2.5 rounded-lg border border-tier-warning-border bg-tier-warning-bg px-4 py-3 text-xs text-tier-warning-ink">
                        <AlertTriangle className="mt-0.5 size-4 shrink-0" />
                        <span>{fallbackNotice}</span>
                    </div>
                )}

                {/* 45/55 Split-View Evidence Workspace */}
                <div className="grid grid-cols-1 items-start gap-5 xl:grid-cols-12">
                    {/* Left 5 cols (~42%): Evidence Viewer */}
                    <div className="rounded-[10px] border border-border bg-muted p-4 xl:sticky xl:top-4 xl:col-span-5">
                        <div className="mb-3 flex items-center justify-between gap-2">
                            <span className="inline-flex items-center gap-1.5 rounded-md border border-primary/25 bg-primary-soft px-2.5 py-0.5 text-xs font-semibold text-primary">
                                <FileImage className="size-3.5" />
                                {ocrConfidence !== null
                                    ? `Bukti Faktur · Akurasi OCR ${ocrConfidence}%`
                                    : previewUrl
                                      ? 'Pratinjau Dokumen Faktur'
                                      : 'Panel Bukti Faktur (Split-View)'}
                            </span>

                            {previewUrl && (
                                <div className="flex items-center gap-1">
                                    {[0.9, 1, 1.15].map((z) => (
                                        <Button
                                            key={z}
                                            type="button"
                                            size="sm"
                                            variant={
                                                zoom === z
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                            className="h-6 px-2 text-[11px]"
                                            onClick={() => setZoom(z)}
                                        >
                                            {Math.round(z * 100)}%
                                        </Button>
                                    ))}
                                </div>
                            )}
                        </div>

                        {previewUrl ? (
                            <div className="overflow-auto rounded-lg border border-border-strong bg-card p-3">
                                <img
                                    src={previewUrl}
                                    alt="Pratinjau Faktur PBF"
                                    className="mx-auto w-full rounded transition-transform"
                                    style={{
                                        transform: `scale(${zoom})`,
                                        transformOrigin: 'top center',
                                    }}
                                />

                                <div className="mt-3 space-y-1.5 border-t border-border pt-3">
                                    <p className="text-[11px] font-semibold text-muted-foreground">
                                        Ringkasan Baris Terekstrak (sorot untuk
                                        sinkron ke form kanan):
                                    </p>
                                    {form.data.items.map((item, idx) => {
                                        const diag = rowDiagnostics[idx];
                                        const isHighlighted =
                                            hoveredRow === idx;
                                        return (
                                            <div
                                                key={idx}
                                                onMouseEnter={() =>
                                                    setHoveredRow(idx)
                                                }
                                                onMouseLeave={() =>
                                                    setHoveredRow(null)
                                                }
                                                className={`flex items-center justify-between rounded-md border px-2.5 py-1.5 text-xs transition-colors ${
                                                    isHighlighted
                                                        ? 'border-primary bg-primary-soft/70 ring-1 ring-primary'
                                                        : diag.needsReview
                                                          ? 'border-tier-warning-border bg-tier-warning-bg/70'
                                                          : 'border-tier-safe-border bg-tier-safe-bg/60'
                                                }`}
                                            >
                                                <span className="truncate font-medium text-foreground">
                                                    {idx + 1}.{' '}
                                                    {diag.med?.name ??
                                                        item.raw_name ??
                                                        'Belum dipetakan'}
                                                </span>
                                                <span className="ml-2 shrink-0 font-mono text-[11px] tabular-nums">
                                                    {item.batch_number || '—'} ·{' '}
                                                    {formatRp(
                                                        Number(item.qty) *
                                                            Number(
                                                                item.unit_price,
                                                            ),
                                                    )}
                                                </span>
                                            </div>
                                        );
                                    })}
                                </div>
                            </div>
                        ) : (
                            <div className="flex flex-col items-center justify-center rounded-lg border border-dashed border-border-strong bg-card/70 px-6 py-12 text-center">
                                <FileImage className="mb-3 size-9 text-muted-foreground/70" />
                                <p className="text-sm font-semibold text-foreground">
                                    Belum Ada Gambar Faktur Dipilih
                                </p>
                                <p className="mt-1 max-w-xs text-xs text-muted-foreground">
                                    Klik salah satu{' '}
                                    <strong>Contoh Faktur AI</strong> di atas
                                    atau unggah foto faktur PBF untuk mengisi
                                    otomatis baris obat di sisi kanan.
                                </p>
                                <div className="mt-4 flex flex-wrap justify-center gap-2">
                                    <Button
                                        type="button"
                                        size="sm"
                                        onClick={() =>
                                            void runOcrScan({
                                                sampleId: 'sample_kimia_farma',
                                            })
                                        }
                                    >
                                        <Sparkles className="size-3.5" />
                                        Muat Contoh Kimia Farma
                                    </Button>
                                </div>
                            </div>
                        )}
                    </div>

                    {/* Right 7 cols (~58%): Multi-Input Verification Form */}
                    <form
                        onSubmit={handleSubmit}
                        className="rounded-[10px] border border-border bg-card xl:col-span-7"
                    >
                        <div className="flex flex-wrap items-center justify-between gap-2 border-b border-border px-5 py-3.5">
                            <div>
                                <h2 className="text-sm font-bold text-foreground">
                                    Form Verifikasi &amp; Multi-Input Penerimaan
                                </h2>
                                <p className="text-xs text-muted-foreground">
                                    Seluruh baris disimpan atomik ke batch stok
                                    dan Kartu Stok Digital
                                </p>
                            </div>
                            <div className="flex flex-wrap gap-1.5">
                                <span className="inline-flex items-center gap-1 rounded-md border border-tier-safe-border bg-tier-safe-bg px-2 py-0.5 text-[11px] font-semibold text-tier-safe-ink tabular-nums">
                                    <CheckCircle2 className="size-3" />
                                    {verifiedCount} Siap
                                </span>
                                {reviewCount > 0 && (
                                    <span className="inline-flex items-center gap-1 rounded-md border border-tier-warning-border bg-tier-warning-bg px-2 py-0.5 text-[11px] font-semibold text-tier-warning-ink tabular-nums">
                                        {reviewCount} Perlu Cek
                                    </span>
                                )}
                                {spikeCount > 0 && (
                                    <span className="inline-flex items-center gap-1 rounded-md border border-tier-critical-border bg-tier-critical-bg px-2 py-0.5 text-[11px] font-semibold text-tier-critical-ink tabular-nums">
                                        {spikeCount} Harga Naik &gt;
                                        {priceSpikeThreshold}%
                                    </span>
                                )}
                            </div>
                        </div>

                        <div className="space-y-5 p-5">
                            {/* Invoice Header */}
                            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div className="grid min-w-0 gap-1.5 sm:col-span-2">
                                    <Label htmlFor="supplier_id">
                                        Supplier (PBF)
                                    </Label>
                                    <select
                                        id="supplier_id"
                                        value={form.data.supplier_id}
                                        onChange={(e) =>
                                            form.setData(
                                                'supplier_id',
                                                Number(e.target.value),
                                            )
                                        }
                                        className="h-9 w-full min-w-0 max-w-full truncate rounded-md border border-input bg-card px-2.5 text-sm"
                                        required
                                    >
                                        <option value="">
                                            Pilih Supplier...
                                        </option>
                                        {suppliers.map((sup) => (
                                            <option key={sup.id} value={sup.id}>
                                                {sup.name} (H-
                                                {sup.return_window_days})
                                            </option>
                                        ))}
                                    </select>
                                    <InputError
                                        message={form.errors.supplier_id}
                                    />
                                </div>

                                <div className="grid min-w-0 gap-1.5">
                                    <Label htmlFor="invoice_number">
                                        No. Faktur PBF
                                    </Label>
                                    <Input
                                        id="invoice_number"
                                        className="font-mono text-xs"
                                        value={form.data.invoice_number}
                                        onChange={(e) =>
                                            form.setData(
                                                'invoice_number',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="KF-INV-2026-8841"
                                        required
                                    />
                                    <InputError
                                        message={form.errors.invoice_number}
                                    />
                                </div>

                                <div className="grid min-w-0 gap-1.5">
                                    <Label htmlFor="invoice_date">
                                        Tanggal Faktur
                                    </Label>
                                    <Input
                                        id="invoice_date"
                                        type="date"
                                        className="tabular-nums"
                                        value={form.data.invoice_date}
                                        onChange={(e) =>
                                            form.setData(
                                                'invoice_date',
                                                e.target.value,
                                            )
                                        }
                                        required
                                    />
                                    <InputError
                                        message={form.errors.invoice_date}
                                    />
                                </div>
                            </div>

                            {/* Dynamic Multi-Row Items */}
                            <div className="space-y-3">
                                <div className="flex items-center justify-between">
                                    <span className="text-xs font-semibold text-foreground">
                                        Daftar Obat Diterima (
                                        {form.data.items.length} Baris)
                                    </span>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={addRow}
                                        data-test="add-item-row-btn"
                                    >
                                        <Plus className="size-3.5" />
                                        Tambah Baris
                                    </Button>
                                </div>

                                {form.data.items.map((item, idx) => {
                                    const diag = rowDiagnostics[idx];
                                    const isHighlighted = hoveredRow === idx;
                                    return (
                                        <div
                                            key={idx}
                                            onMouseEnter={() =>
                                                setHoveredRow(idx)
                                            }
                                            onMouseLeave={() =>
                                                setHoveredRow(null)
                                            }
                                            className={`rounded-lg border p-3.5 transition-colors ${
                                                isHighlighted
                                                    ? 'border-primary bg-primary-soft/30'
                                                    : 'border-border bg-background/40'
                                            }`}
                                        >
                                            <div className="mb-2.5 flex flex-wrap items-center justify-between gap-2">
                                                <div className="flex flex-wrap items-center gap-1.5">
                                                    <span className="font-mono text-xs font-bold text-muted-foreground">
                                                        #{idx + 1}
                                                    </span>
                                                    {item.confidence !== null &&
                                                        item.confidence !==
                                                            undefined && (
                                                            <span
                                                                className={`rounded border px-1.5 py-0.5 text-[11px] font-semibold tabular-nums ${
                                                                    item.confidence >=
                                                                    85
                                                                        ? 'border-tier-safe-border bg-tier-safe-bg text-tier-safe-ink'
                                                                        : 'border-tier-warning-border bg-tier-warning-bg text-tier-warning-ink'
                                                                }`}
                                                            >
                                                                OCR{' '}
                                                                {
                                                                    item.confidence
                                                                }
                                                                %
                                                            </span>
                                                        )}
                                                    {diag.isSpike &&
                                                        diag.pct !== null && (
                                                            <span
                                                                data-test={`price-spike-badge-${idx}`}
                                                                className="inline-flex items-center gap-1 rounded border border-tier-critical-border bg-tier-critical-bg px-2 py-0.5 text-[11px] font-semibold text-tier-critical-ink tabular-nums"
                                                            >
                                                                <AlertTriangle className="size-3" />
                                                                Harga Naik +
                                                                {diag.pct}% (vs{' '}
                                                                {diag.prevPrice
                                                                    ? formatRp(
                                                                          diag.prevPrice,
                                                                      )
                                                                    : 'terakhir'}
                                                                )
                                                            </span>
                                                        )}
                                                    {diag.isShortDated && (
                                                        <span className="rounded border border-tier-critical-border bg-tier-critical-bg px-2 py-0.5 text-[11px] font-semibold text-tier-critical-ink tabular-nums">
                                                            ED Pendek (
                                                            {diag.expDays} hr)
                                                        </span>
                                                    )}
                                                </div>

                                                {form.data.items.length > 1 && (
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="sm"
                                                        className="h-7 px-2 text-xs text-muted-foreground hover:text-destructive"
                                                        onClick={() =>
                                                            removeRow(idx)
                                                        }
                                                    >
                                                        <Trash2 className="size-3.5" />
                                                    </Button>
                                                )}
                                            </div>

                                            <div className="grid grid-cols-1 gap-2.5 md:grid-cols-12">
                                                <div className="grid min-w-0 gap-1 md:col-span-5">
                                                    <Label className="text-xs">
                                                        Obat (SKU)
                                                    </Label>
                                                    <select
                                                        value={item.medicine_id}
                                                        onChange={(e) =>
                                                            updateRow(
                                                                idx,
                                                                'medicine_id',
                                                                Number(
                                                                    e.target
                                                                        .value,
                                                                ),
                                                            )
                                                        }
                                                        className="h-9 w-full min-w-0 max-w-full truncate rounded-md border border-input bg-card px-2 text-xs"
                                                        required
                                                    >
                                                        <option value="">
                                                            Pilih Obat...
                                                        </option>
                                                        {medicines.map((m) => (
                                                            <option
                                                                key={m.id}
                                                                value={m.id}
                                                            >
                                                                {m.name} (
                                                                {m.base_unit})
                                                            </option>
                                                        ))}
                                                    </select>
                                                    <InputError
                                                        message={getFieldError(
                                                            `items.${idx}.medicine_id`,
                                                        )}
                                                    />
                                                </div>

                                                <div className="grid gap-1 md:col-span-3">
                                                    <Label className="text-xs">
                                                        No. Batch
                                                    </Label>
                                                    <Input
                                                        className="h-9 font-mono text-xs"
                                                        value={
                                                            item.batch_number
                                                        }
                                                        onChange={(e) =>
                                                            updateRow(
                                                                idx,
                                                                'batch_number',
                                                                e.target.value,
                                                            )
                                                        }
                                                        placeholder="AMX-2612A"
                                                        required
                                                    />
                                                    <InputError
                                                        message={getFieldError(
                                                            `items.${idx}.batch_number`,
                                                        )}
                                                    />
                                                </div>

                                                <div className="grid gap-1 md:col-span-4">
                                                    <Label className="text-xs">
                                                        Tanggal ED
                                                    </Label>
                                                    <Input
                                                        type="date"
                                                        className="h-9 text-xs tabular-nums"
                                                        value={item.expired_at}
                                                        onChange={(e) =>
                                                            updateRow(
                                                                idx,
                                                                'expired_at',
                                                                e.target.value,
                                                            )
                                                        }
                                                        required
                                                    />
                                                    <InputError
                                                        message={getFieldError(
                                                            `items.${idx}.expired_at`,
                                                        )}
                                                    />
                                                </div>

                                                <div className="grid gap-1 md:col-span-2">
                                                    <Label className="text-xs">
                                                        Qty
                                                    </Label>
                                                    <Input
                                                        type="number"
                                                        min={1}
                                                        className="h-9 text-xs tabular-nums"
                                                        value={item.qty}
                                                        onChange={(e) =>
                                                            updateRow(
                                                                idx,
                                                                'qty',
                                                                Number(
                                                                    e.target
                                                                        .value,
                                                                ),
                                                            )
                                                        }
                                                        required
                                                    />
                                                    <InputError
                                                        message={getFieldError(
                                                            `items.${idx}.qty`,
                                                        )}
                                                    />
                                                </div>

                                                <div className="grid gap-1 md:col-span-3">
                                                    <Label className="text-xs">
                                                        Harga Beli (Rp)
                                                    </Label>
                                                    <Input
                                                        type="number"
                                                        min={0}
                                                        className="h-9 text-xs tabular-nums"
                                                        value={item.unit_price}
                                                        onChange={(e) =>
                                                            updateRow(
                                                                idx,
                                                                'unit_price',
                                                                Number(
                                                                    e.target
                                                                        .value,
                                                                ),
                                                            )
                                                        }
                                                        required
                                                    />
                                                    <InputError
                                                        message={getFieldError(
                                                            `items.${idx}.unit_price`,
                                                        )}
                                                    />
                                                </div>

                                                <div className="grid min-w-0 gap-1 md:col-span-4">
                                                    <Label className="text-xs">
                                                        Lokasi Rak
                                                    </Label>
                                                    <select
                                                        value={
                                                            item.storage_location_id
                                                        }
                                                        onChange={(e) =>
                                                            updateRow(
                                                                idx,
                                                                'storage_location_id',
                                                                Number(
                                                                    e.target
                                                                        .value,
                                                                ),
                                                            )
                                                        }
                                                        className="h-9 w-full min-w-0 max-w-full truncate rounded-md border border-input bg-card px-2 text-xs"
                                                        required
                                                    >
                                                        <option value="">
                                                            Pilih Rak...
                                                        </option>
                                                        {locations.map((l) => (
                                                            <option
                                                                key={l.id}
                                                                value={l.id}
                                                            >
                                                                {l.code} —{' '}
                                                                {l.name}
                                                            </option>
                                                        ))}
                                                    </select>
                                                    <InputError
                                                        message={getFieldError(
                                                            `items.${idx}.storage_location_id`,
                                                        )}
                                                    />
                                                </div>

                                                <div className="flex min-w-0 flex-col justify-end text-right md:col-span-3">
                                                    <span className="text-[11px] text-muted-foreground">
                                                        Subtotal
                                                    </span>
                                                    <span className="text-sm font-bold text-foreground tabular-nums">
                                                        {formatRp(
                                                            Number(item.qty) *
                                                                Number(
                                                                    item.unit_price,
                                                                ),
                                                        )}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>

                            <div className="grid gap-1.5">
                                <Label htmlFor="notes">
                                    Catatan Penerimaan (Opsional)
                                </Label>
                                <Input
                                    id="notes"
                                    value={form.data.notes}
                                    onChange={(e) =>
                                        form.setData('notes', e.target.value)
                                    }
                                    placeholder="Misal: Kondisi segel utuh, suhu pengiriman cold chain 4°C"
                                />
                            </div>
                        </div>

                        <div className="flex flex-wrap items-center justify-between gap-3 border-t border-border bg-muted/30 px-5 py-4">
                            <div>
                                <div className="text-xs text-muted-foreground">
                                    Total Nilai Faktur ({form.data.items.length}{' '}
                                    batch)
                                </div>
                                <div className="text-2xl font-bold tracking-tight text-foreground tabular-nums">
                                    {formatRp(grandTotal)}
                                </div>
                            </div>

                            <Button
                                type="submit"
                                disabled={form.processing}
                                data-test="submit-receiving-btn"
                            >
                                {form.processing && <Spinner />}
                                Simpan Penerimaan &amp; Masuk Stok
                            </Button>
                        </div>
                    </form>
                </div>
            </div>
        </>
    );
}

ReceivingCreate.layout = {
    breadcrumbs: [
        {
            title: 'Penerimaan Faktur',
            href: receivingIndex(),
        },
        {
            title: 'Terima Faktur & AI Scan',
            href: receivingCreate(),
        },
    ],
};
