import { Form } from '@inertiajs/react';
import {
    ClipboardCheck,
    Download,
    Eye,
    FileText,
    Plus,
    Send,
    X,
} from 'lucide-react';
import { useMemo, useState } from 'react';

import { store as storeScreening } from '@/actions/App/Http/Controllers/Rec/ChairScreeningController';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Skeleton } from '@/components/ui/skeleton';
import { cn } from '@/lib/utils';

export type DocumentCheckStatus =
    | 'pending'
    | 'accepted'
    | 'returned'
    | 'missing'
    | 'none';
export type ProtocolFileStatus = 'active' | 'revised';

export type InitialDocumentCheckItem = {
    chairNote: string | null;
    fileId: string | null;
    fileName: string | null;
    fileStatus: ProtocolFileStatus | null;
    fileStatusLabel: string | null;
    fileUrl: string | null;
    isChairRequested: boolean;
    itemKey: string;
    itemType: 'document' | 'custom_document';
    label: string;
    mimeType: string | null;
    required: boolean;
    sectionKey: string;
    sectionTitle: string;
    sortOrder: number;
    status: DocumentCheckStatus;
};

export type InitialDocumentCheck = {
    canUpdate: boolean;
    downloadAllUrl: string | null;
    items: InitialDocumentCheckItem[];
    submissionKind: string | null;
    summaryNote: string | null;
    title: string;
};

type ItemState = {
    chairNote: string;
    status: DocumentCheckStatus;
};

export default function InitialSubmissionCheckCard({
    check,
    protocolId,
}: {
    check: InitialDocumentCheck;
    protocolId: number;
}) {
    const baseItems = useMemo(
        () => check.items.filter((item) => !item.isChairRequested),
        [check.items],
    );
    const [requestedItems, setRequestedItems] = useState<
        InitialDocumentCheckItem[]
    >(() => check.items.filter((item) => item.isChairRequested));
    const allItems = useMemo(
        () =>
            [...baseItems, ...requestedItems].sort(
                (left, right) => left.sortOrder - right.sortOrder,
            ),
        [baseItems, requestedItems],
    );
    const [itemStates, setItemStates] = useState<Record<string, ItemState>>(
        () =>
            Object.fromEntries(
                check.items.map((item) => [
                    checkItemKey(item),
                    {
                        chairNote: item.chairNote ?? '',
                        status: item.status,
                    },
                ]),
            ),
    );
    const [previewOpen, setPreviewOpen] = useState(false);
    const [requestOpen, setRequestOpen] = useState(false);
    const [selectedDocumentKey, setSelectedDocumentKey] = useState<
        string | null
    >(null);
    const [loadedPreviewKey, setLoadedPreviewKey] = useState<string | null>(
        null,
    );

    const submittedDocuments = useMemo(
        () => allItems.filter((item) => item.fileId && item.fileName),
        [allItems],
    );
    const hasDownloadableDocuments = submittedDocuments.some(
        (item) => item.fileUrl,
    );
    const missingDocuments = useMemo(
        () => allItems.filter((item) => !item.fileId),
        [allItems],
    );
    const groupedSubmittedDocuments = useMemo(
        () => groupCheckItems(submittedDocuments),
        [submittedDocuments],
    );
    const selectedDocument = useMemo(() => {
        if (submittedDocuments.length === 0) {
            return null;
        }

        return (
            submittedDocuments.find(
                (item) => checkItemKey(item) === selectedDocumentKey,
            ) ?? submittedDocuments[0]
        );
    }, [selectedDocumentKey, submittedDocuments]);

    const actionableItems = allItems.filter((item) =>
        isActionableStatus(
            itemStates[checkItemKey(item)]?.status ?? item.status,
        ),
    );
    const hasActionableItems = actionableItems.length > 0;
    const hasPendingItems = allItems.some(
        (item) =>
            (itemStates[checkItemKey(item)]?.status ?? item.status) ===
            'pending',
    );
    const hasMissingNotes = actionableItems.some((item) => {
        const state = itemStates[checkItemKey(item)];

        return !state || state.chairNote.trim() === '';
    });
    const hasUntitledRequestedDocuments = requestedItems.some(
        (item) => item.label.trim() === '',
    );
    const generatedSummary = buildScreeningSummary(
        allItems.map((item) => ({
            chairNote: itemStates[checkItemKey(item)]?.chairNote ?? '',
            label: item.label,
            status: itemStates[checkItemKey(item)]?.status ?? item.status,
        })),
    );

    function updateItem(
        item: InitialDocumentCheckItem,
        update: Partial<ItemState>,
    ) {
        setItemStates((current) => ({
            ...current,
            [checkItemKey(item)]: {
                chairNote: current[checkItemKey(item)]?.chairNote ?? '',
                status: current[checkItemKey(item)]?.status ?? item.status,
                ...update,
            },
        }));
    }

    function addRequestedCustomDocument() {
        const itemKey = `chair-requested-custom-document-${crypto.randomUUID()}`;
        const nextItem: InitialDocumentCheckItem = {
            chairNote: '',
            fileId: null,
            fileName: null,
            fileStatus: null,
            fileStatusLabel: null,
            fileUrl: null,
            isChairRequested: true,
            itemKey,
            itemType: 'custom_document',
            label: '',
            mimeType: null,
            required: true,
            sectionKey: 'supplementary_documents',
            sectionTitle: 'Supplementary Documents',
            sortOrder: 800 + requestedItems.length,
            status: 'missing',
        };

        setRequestedItems((current) => [...current, nextItem]);
        setItemStates((current) => ({
            ...current,
            [checkItemKey(nextItem)]: {
                chairNote: '',
                status: 'missing',
            },
        }));
    }

    function updateRequestedDocumentLabel(itemKey: string, label: string) {
        setRequestedItems((current) =>
            current.map((item) =>
                item.itemKey === itemKey ? { ...item, label } : item,
            ),
        );
    }

    function removeRequestedDocument(item: InitialDocumentCheckItem) {
        setRequestedItems((current) =>
            current.filter((candidate) => candidate.itemKey !== item.itemKey),
        );
        setItemStates((current) => {
            const next = { ...current };
            delete next[checkItemKey(item)];

            return next;
        });
    }

    function openPreview(item?: InitialDocumentCheckItem) {
        const document = item ?? submittedDocuments[0] ?? null;

        if (!document) {
            return;
        }

        setLoadedPreviewKey(null);
        setSelectedDocumentKey(checkItemKey(document));
        setPreviewOpen(true);
    }

    return (
        <Card className="gap-5">
            <CardHeader>
                <div className="flex flex-col justify-between gap-3 lg:flex-row lg:items-start">
                    <div className="grid gap-1">
                        <CardTitle className="flex items-center gap-2">
                            <ClipboardCheck className="size-5" />
                            {check.title}
                        </CardTitle>
                        <CardDescription>
                            Check completeness first. Routing, reviewer
                            assignment, decisions, and archiving stay hidden
                            until this process is cleared.
                        </CardDescription>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button
                            disabled={submittedDocuments.length === 0}
                            onClick={() => openPreview()}
                            type="button"
                            variant="outline"
                        >
                            <Eye />
                            Preview documents
                        </Button>
                        <Button
                            onClick={() => setRequestOpen(true)}
                            type="button"
                            variant="outline"
                        >
                            <Plus />
                            Request documents
                        </Button>
                        {check.downloadAllUrl && hasDownloadableDocuments ? (
                            <Button asChild variant="outline">
                                <a href={check.downloadAllUrl}>
                                    <Download />
                                    Download all
                                </a>
                            </Button>
                        ) : null}
                    </div>
                </div>
            </CardHeader>
            <CardContent>
                <Form
                    {...storeScreening.form(protocolId)}
                    className="grid gap-5"
                >
                    {({ errors, processing }) => (
                        <>
                            <HiddenChecklistInputs
                                itemStates={itemStates}
                                items={allItems}
                            />

                            <div className="grid gap-4">
                                {submittedDocuments.length > 0 ? (
                                    groupedSubmittedDocuments.map((group) => (
                                        <section
                                            className="grid gap-3 rounded-lg border p-4"
                                            key={group.sectionKey}
                                        >
                                            <h3 className="text-sm font-semibold">
                                                {group.sectionTitle}
                                            </h3>

                                            <div className="grid gap-3">
                                                {group.items.map((item) => {
                                                    const fieldIndex =
                                                        allItems.findIndex(
                                                            (candidate) =>
                                                                checkItemKey(
                                                                    candidate,
                                                                ) ===
                                                                checkItemKey(
                                                                    item,
                                                                ),
                                                        );
                                                    const state = itemStates[
                                                        checkItemKey(item)
                                                    ] ?? {
                                                        chairNote:
                                                            item.chairNote ??
                                                            '',
                                                        status: item.status,
                                                    };

                                                    return (
                                                        <SubmittedDocumentRow
                                                            canUpdate={
                                                                check.canUpdate
                                                            }
                                                            errors={errors}
                                                            fieldIndex={
                                                                fieldIndex
                                                            }
                                                            item={item}
                                                            key={checkItemKey(
                                                                item,
                                                            )}
                                                            onPreview={
                                                                openPreview
                                                            }
                                                            onStatusChange={(
                                                                status,
                                                            ) =>
                                                                updateItem(
                                                                    item,
                                                                    {
                                                                        chairNote:
                                                                            status ===
                                                                            'returned'
                                                                                ? state.chairNote
                                                                                : '',
                                                                        status,
                                                                    },
                                                                )
                                                            }
                                                            onNoteChange={(
                                                                chairNote,
                                                            ) =>
                                                                updateItem(
                                                                    item,
                                                                    {
                                                                        chairNote,
                                                                    },
                                                                )
                                                            }
                                                            processing={
                                                                processing
                                                            }
                                                            state={state}
                                                        />
                                                    );
                                                })}
                                            </div>
                                        </section>
                                    ))
                                ) : (
                                    <section className="grid gap-3 rounded-lg border border-dashed p-6 text-center">
                                        <div className="mx-auto flex size-10 items-center justify-center rounded-full bg-muted">
                                            <FileText className="size-5 text-muted-foreground" />
                                        </div>
                                        <div className="grid gap-1">
                                            <h3 className="text-sm font-semibold">
                                                No submitted documents
                                            </h3>
                                            <p className="text-sm text-muted-foreground">
                                                Use the request dialog to
                                                request missing or custom
                                                documents from the proponent.
                                            </p>
                                        </div>
                                        <div>
                                            <Button
                                                onClick={() =>
                                                    setRequestOpen(true)
                                                }
                                                type="button"
                                                variant="outline"
                                            >
                                                <Plus />
                                                Request documents
                                            </Button>
                                        </div>
                                    </section>
                                )}
                            </div>

                            <input
                                name="summary_note"
                                type="hidden"
                                value={generatedSummary}
                            />

                            <section className="grid gap-2 rounded-lg border bg-muted/20 p-4">
                                <Label>Message to proponent</Label>
                                <div className="rounded-md border bg-background px-3 py-3">
                                    <p className="text-sm whitespace-pre-wrap text-muted-foreground">
                                        {generatedSummary}
                                    </p>
                                </div>
                                <InputError message={errors.summary_note} />
                            </section>

                            <InputError message={errors.action} />

                            <CardFooter className="px-0">
                                <div className="flex w-full flex-col gap-2 sm:items-end">
                                    {hasPendingItems && !hasActionableItems ? (
                                        <p className="max-w-xl text-sm text-muted-foreground">
                                            Mark each submitted document as
                                            Accepted or Revision before
                                            completing the initial check.
                                        </p>
                                    ) : null}

                                    <Button
                                        disabled={
                                            !check.canUpdate ||
                                            hasMissingNotes ||
                                            hasUntitledRequestedDocuments ||
                                            (!hasActionableItems &&
                                                hasPendingItems) ||
                                            processing
                                        }
                                        name="action"
                                        type="submit"
                                        value={
                                            hasActionableItems
                                                ? 'return_for_changes'
                                                : 'accept'
                                        }
                                        variant={
                                            hasActionableItems
                                                ? 'outline'
                                                : 'default'
                                        }
                                    >
                                        {hasActionableItems ? null : <Send />}
                                        {hasActionableItems
                                            ? 'Send revision request'
                                            : 'Complete initial check'}
                                    </Button>
                                </div>
                            </CardFooter>

                            <DocumentPreviewDialog
                                allItems={allItems}
                                canUpdate={check.canUpdate}
                                document={selectedDocument}
                                documentState={
                                    selectedDocument
                                        ? (itemStates[
                                              checkItemKey(selectedDocument)
                                          ] ?? {
                                              chairNote:
                                                  selectedDocument.chairNote ??
                                                  '',
                                              status: selectedDocument.status,
                                          })
                                        : null
                                }
                                documents={submittedDocuments}
                                errors={errors}
                                loadedPreviewKey={loadedPreviewKey}
                                onDocumentStateChange={(document, update) =>
                                    updateItem(document, update)
                                }
                                onLoadedPreviewKeyChange={setLoadedPreviewKey}
                                onOpenChange={setPreviewOpen}
                                onRequestDocuments={() => {
                                    setPreviewOpen(false);
                                    setRequestOpen(true);
                                }}
                                onSelectedDocumentKeyChange={(key) => {
                                    setLoadedPreviewKey(null);
                                    setSelectedDocumentKey(key);
                                }}
                                open={previewOpen}
                                processing={processing}
                                selectedDocumentKey={selectedDocumentKey}
                            />

                            <RequestDocumentsDialog
                                allItems={allItems}
                                canUpdate={check.canUpdate}
                                errors={errors}
                                itemStates={itemStates}
                                missingDocuments={missingDocuments}
                                onAddRequestedDocument={
                                    addRequestedCustomDocument
                                }
                                onItemStateChange={(item, update) =>
                                    updateItem(item, update)
                                }
                                onOpenChange={setRequestOpen}
                                onRemoveRequestedDocument={
                                    removeRequestedDocument
                                }
                                onRequestedDocumentLabelChange={
                                    updateRequestedDocumentLabel
                                }
                                open={requestOpen}
                                processing={processing}
                            />
                        </>
                    )}
                </Form>
            </CardContent>
        </Card>
    );
}

function HiddenChecklistInputs({
    items,
    itemStates,
}: {
    items: InitialDocumentCheckItem[];
    itemStates: Record<string, ItemState>;
}) {
    return (
        <>
            {items.map((item, index) => {
                const state = itemStates[checkItemKey(item)] ?? {
                    chairNote: item.chairNote ?? '',
                    status: item.status,
                };

                return (
                    <div className="hidden" key={checkItemKey(item)}>
                        <input
                            name={`items[${index}][item_type]`}
                            type="hidden"
                            value={item.itemType}
                        />
                        <input
                            name={`items[${index}][item_key]`}
                            type="hidden"
                            value={item.itemKey}
                        />
                        <input
                            name={`items[${index}][section_key]`}
                            type="hidden"
                            value={item.sectionKey}
                        />
                        <input
                            name={`items[${index}][label_snapshot]`}
                            type="hidden"
                            value={item.label}
                        />
                        <input
                            name={`items[${index}][file_id]`}
                            type="hidden"
                            value={item.fileId ?? ''}
                        />
                        <input
                            name={`items[${index}][status]`}
                            type="hidden"
                            value={state.status}
                        />
                        <input
                            name={`items[${index}][chair_note]`}
                            type="hidden"
                            value={state.chairNote}
                        />
                    </div>
                );
            })}
        </>
    );
}

function SubmittedDocumentRow({
    canUpdate,
    errors,
    fieldIndex,
    item,
    onNoteChange,
    onPreview,
    onStatusChange,
    processing,
    state,
}: {
    canUpdate: boolean;
    errors: Partial<Record<string, string>>;
    fieldIndex: number;
    item: InitialDocumentCheckItem;
    onNoteChange: (chairNote: string) => void;
    onPreview: (item: InitialDocumentCheckItem) => void;
    onStatusChange: (status: DocumentCheckStatus) => void;
    processing: boolean;
    state: ItemState;
}) {
    const statusOptions = [
        ['accepted', 'Accepted'],
        ['returned', 'Revision'],
    ] as const;

    return (
        <div className="grid gap-3 rounded-md border bg-muted/20 p-3">
            <div className="flex flex-col justify-between gap-3 lg:flex-row lg:items-start">
                <div className="grid min-w-0 gap-2">
                    <div className="grid gap-1">
                        <div className="flex flex-wrap items-center gap-2">
                            <p className="text-sm font-medium">{item.label}</p>
                            <Badge
                                variant={
                                    item.required ? 'secondary' : 'outline'
                                }
                            >
                                {item.required ? 'Required' : 'Optional'}
                            </Badge>
                            <StatusBadge status={state.status} />
                            {item.fileStatus === 'revised' ? (
                                <FileStatusBadge label={item.fileStatusLabel} />
                            ) : null}
                        </div>
                        <p className="truncate text-xs text-muted-foreground">
                            {item.fileName}
                        </p>
                    </div>
                </div>

                <div className="flex shrink-0 flex-wrap gap-2">
                    {item.fileUrl ? (
                        <Button
                            onClick={() => onPreview(item)}
                            size="sm"
                            type="button"
                            variant="outline"
                        >
                            <Eye />
                            Preview
                        </Button>
                    ) : null}
                    {statusOptions.map(([value, label]) => (
                        <label
                            className={cn(
                                'inline-flex h-8 cursor-pointer items-center gap-2 rounded-md border px-3 text-xs font-medium transition-colors',
                                state.status === value
                                    ? 'border-primary bg-primary text-primary-foreground'
                                    : 'bg-background hover:bg-accent hover:text-accent-foreground',
                                (!canUpdate || processing) &&
                                    'cursor-not-allowed opacity-60',
                            )}
                            key={value}
                        >
                            <input
                                checked={state.status === value}
                                className="sr-only"
                                disabled={!canUpdate || processing}
                                name={`item_status_${fieldIndex}`}
                                onChange={() =>
                                    onStatusChange(value as DocumentCheckStatus)
                                }
                                type="radio"
                                value={value}
                            />
                            {label}
                        </label>
                    ))}
                </div>
            </div>

            {isActionableStatus(state.status) ? (
                <div className="grid gap-2">
                    <Label htmlFor={`items-${fieldIndex}-chair-note`}>
                        Revision / Request Note
                    </Label>
                    <textarea
                        className="min-h-20 rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                        disabled={!canUpdate || processing}
                        id={`items-${fieldIndex}-chair-note`}
                        onChange={(event) => onNoteChange(event.target.value)}
                        placeholder="Describe what the proponent needs to correct or submit."
                        value={state.chairNote}
                    />
                    <InputError
                        message={errors[`items.${fieldIndex}.chair_note`]}
                    />
                </div>
            ) : null}
        </div>
    );
}

function DocumentPreviewDialog({
    allItems,
    canUpdate,
    document,
    documents,
    documentState,
    errors,
    loadedPreviewKey,
    onDocumentStateChange,
    onLoadedPreviewKeyChange,
    onOpenChange,
    onRequestDocuments,
    onSelectedDocumentKeyChange,
    open,
    processing,
    selectedDocumentKey,
}: {
    allItems: InitialDocumentCheckItem[];
    canUpdate: boolean;
    document: InitialDocumentCheckItem | null;
    documentState: ItemState | null;
    documents: InitialDocumentCheckItem[];
    errors: Partial<Record<string, string>>;
    loadedPreviewKey: string | null;
    onDocumentStateChange: (
        document: InitialDocumentCheckItem,
        update: Partial<ItemState>,
    ) => void;
    onLoadedPreviewKeyChange: (key: string | null) => void;
    onOpenChange: (open: boolean) => void;
    onRequestDocuments: () => void;
    onSelectedDocumentKeyChange: (key: string) => void;
    open: boolean;
    processing: boolean;
    selectedDocumentKey: string | null;
}) {
    const documentKey = document ? checkItemKey(document) : null;
    const canPreview = Boolean(
        document?.fileUrl && canPreviewDocument(document.mimeType),
    );
    const isPreviewLoading = Boolean(
        open && canPreview && documentKey && loadedPreviewKey !== documentKey,
    );

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="grid h-[min(92vh,960px)] w-[calc(100vw-1rem)] max-w-[calc(100vw-1rem)] grid-rows-[auto_minmax(0,1fr)] gap-0 overflow-hidden p-0 sm:w-[calc(100vw-3rem)] sm:max-w-[calc(100vw-3rem)] 2xl:w-[1400px] 2xl:max-w-[1400px]">
                <DialogHeader className="border-b px-6 py-4">
                    <DialogTitle>
                        {document?.label ?? 'Initial Submission Documents'}
                    </DialogTitle>
                    <DialogDescription>
                        Preview submitted documents and mark the selected file
                        as approved or requiring revision.
                    </DialogDescription>
                </DialogHeader>

                <div className="grid min-h-0 overflow-hidden md:grid-cols-[minmax(0,1fr)_22rem]">
                    <div className="min-h-0 overflow-hidden border-b bg-muted/20 p-3 md:border-r md:border-b-0">
                        {document?.fileUrl ? (
                            canPreview ? (
                                document.mimeType?.startsWith('image/') ? (
                                    <div className="relative flex h-full items-center justify-center overflow-auto rounded-lg border bg-background p-4">
                                        <img
                                            alt={document.label}
                                            className={cn(
                                                'max-h-full max-w-full rounded-md shadow-sm transition-opacity',
                                                isPreviewLoading
                                                    ? 'opacity-0'
                                                    : 'opacity-100',
                                            )}
                                            key={documentKey}
                                            onError={() =>
                                                onLoadedPreviewKeyChange(
                                                    documentKey,
                                                )
                                            }
                                            onLoad={() =>
                                                onLoadedPreviewKeyChange(
                                                    documentKey,
                                                )
                                            }
                                            src={document.fileUrl}
                                        />
                                        {isPreviewLoading ? (
                                            <PreviewSkeleton />
                                        ) : null}
                                    </div>
                                ) : (
                                    <div className="relative h-full overflow-hidden rounded-lg border bg-background">
                                        <iframe
                                            className="h-full w-full bg-background"
                                            key={documentKey}
                                            onLoad={() =>
                                                onLoadedPreviewKeyChange(
                                                    documentKey,
                                                )
                                            }
                                            src={document.fileUrl}
                                            title={document.label}
                                        />
                                        {isPreviewLoading ? (
                                            <PreviewSkeleton />
                                        ) : null}
                                    </div>
                                )
                            ) : (
                                <div className="relative flex h-full items-center justify-center overflow-auto rounded-lg border bg-background p-4">
                                    <div className="flex flex-col items-center justify-center gap-3 text-center">
                                        <FileText className="size-8 text-muted-foreground" />
                                        <p className="text-sm font-medium">
                                            Preview is not available for this
                                            file type.
                                        </p>
                                        <p className="max-w-sm text-sm text-muted-foreground">
                                            Use Download all from the Initial
                                            Submission Check header to get the
                                            submitted file package.
                                        </p>
                                    </div>
                                </div>
                            )
                        ) : (
                            <div className="flex h-full flex-col items-center justify-center gap-3 rounded-lg border border-dashed bg-background p-8 text-center">
                                <FileText className="size-8 text-muted-foreground" />
                                <p className="text-sm font-medium">
                                    No submitted document is selected.
                                </p>
                                <p className="max-w-sm text-sm text-muted-foreground">
                                    Select a submitted document from the list to
                                    preview it here.
                                </p>
                            </div>
                        )}
                    </div>

                    <aside className="grid min-h-0 grid-rows-[minmax(0,1fr)_auto] overflow-hidden bg-background">
                        <div className="min-h-0 overflow-y-auto p-3">
                            <section className="grid gap-2">
                                <h3 className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                                    Submitted documents
                                </h3>
                                <div className="grid gap-2">
                                    {documents.length > 0 ? (
                                        documents.map((candidate) => {
                                            const candidateKey =
                                                checkItemKey(candidate);
                                            const isActive =
                                                candidateKey ===
                                                (selectedDocumentKey ??
                                                    documentKey);

                                            return (
                                                <button
                                                    className={cn(
                                                        'grid gap-1 rounded-lg border p-3 text-left transition',
                                                        isActive
                                                            ? 'border-primary bg-primary/5'
                                                            : 'hover:bg-muted/50',
                                                    )}
                                                    key={candidateKey}
                                                    onClick={() =>
                                                        onSelectedDocumentKeyChange(
                                                            candidateKey,
                                                        )
                                                    }
                                                    type="button"
                                                >
                                                    <span className="text-sm font-medium">
                                                        {candidate.label}
                                                    </span>
                                                    {candidate.fileStatus ===
                                                    'revised' ? (
                                                        <FileStatusBadge
                                                            label={
                                                                candidate.fileStatusLabel
                                                            }
                                                        />
                                                    ) : null}
                                                    <span className="truncate text-xs text-muted-foreground">
                                                        {candidate.fileName}
                                                    </span>
                                                </button>
                                            );
                                        })
                                    ) : (
                                        <div className="rounded-lg border border-dashed p-3 text-sm text-muted-foreground">
                                            No documents were uploaded for this
                                            initial submission.
                                        </div>
                                    )}
                                </div>
                            </section>
                        </div>

                        {document && documentState && document.fileUrl ? (
                            <div className="grid gap-3 border-t p-4">
                                <Button
                                    className="w-full"
                                    onClick={onRequestDocuments}
                                    type="button"
                                    variant="outline"
                                >
                                    <Plus />
                                    Request documents
                                </Button>

                                <div className="flex flex-wrap gap-2">
                                    <Button
                                        disabled={!canUpdate || processing}
                                        onClick={() =>
                                            onDocumentStateChange(document, {
                                                chairNote: '',
                                                status: 'accepted',
                                            })
                                        }
                                        type="button"
                                        variant={
                                            documentState.status === 'accepted'
                                                ? 'default'
                                                : 'outline'
                                        }
                                    >
                                        Accepted
                                    </Button>
                                    <Button
                                        disabled={!canUpdate || processing}
                                        onClick={() =>
                                            onDocumentStateChange(document, {
                                                status: 'returned',
                                            })
                                        }
                                        type="button"
                                        variant={
                                            documentState.status === 'returned'
                                                ? 'default'
                                                : 'outline'
                                        }
                                    >
                                        Revision
                                    </Button>
                                </div>

                                {documentState.status === 'returned' ? (
                                    <div className="grid gap-2">
                                        <Label htmlFor="preview-chair-note">
                                            Revision Note
                                        </Label>
                                        <textarea
                                            className="min-h-24 rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                                            disabled={!canUpdate || processing}
                                            id="preview-chair-note"
                                            onChange={(event) =>
                                                onDocumentStateChange(
                                                    document,
                                                    {
                                                        chairNote:
                                                            event.target.value,
                                                    },
                                                )
                                            }
                                            placeholder="Describe the required revision."
                                            value={documentState.chairNote}
                                        />
                                        <InputError
                                            message={
                                                errors[
                                                    `items.${allItems.findIndex(
                                                        (candidate) =>
                                                            checkItemKey(
                                                                candidate,
                                                            ) === documentKey,
                                                    )}.chair_note`
                                                ]
                                            }
                                        />
                                    </div>
                                ) : null}
                            </div>
                        ) : null}
                    </aside>
                </div>
            </DialogContent>
        </Dialog>
    );
}

function RequestDocumentsDialog({
    allItems,
    canUpdate,
    errors,
    itemStates,
    missingDocuments,
    onAddRequestedDocument,
    onItemStateChange,
    onOpenChange,
    onRemoveRequestedDocument,
    onRequestedDocumentLabelChange,
    open,
    processing,
}: {
    allItems: InitialDocumentCheckItem[];
    canUpdate: boolean;
    errors: Partial<Record<string, string>>;
    itemStates: Record<string, ItemState>;
    missingDocuments: InitialDocumentCheckItem[];
    onAddRequestedDocument: () => void;
    onItemStateChange: (
        item: InitialDocumentCheckItem,
        update: Partial<ItemState>,
    ) => void;
    onOpenChange: (open: boolean) => void;
    onRemoveRequestedDocument: (item: InitialDocumentCheckItem) => void;
    onRequestedDocumentLabelChange: (itemKey: string, label: string) => void;
    open: boolean;
    processing: boolean;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="grid max-h-[min(92vh,820px)] w-[calc(100vw-1rem)] max-w-[calc(100vw-1rem)] grid-rows-[auto_minmax(0,1fr)] gap-0 overflow-hidden p-0 sm:w-[calc(100vw-3rem)] sm:max-w-3xl">
                <DialogHeader className="border-b px-6 py-4">
                    <DialogTitle>Request documents</DialogTitle>
                    <DialogDescription>
                        Review documents that were not submitted and add custom
                        document requests for the proponent.
                    </DialogDescription>
                </DialogHeader>

                <div className="grid min-h-0 gap-4 overflow-y-auto p-4">
                    <div className="flex items-center justify-between gap-3">
                        <div className="grid gap-1">
                            <h3 className="text-sm font-semibold">
                                Not submitted documents
                            </h3>
                            <p className="text-sm text-muted-foreground">
                                Select Request only for documents you want the
                                proponent to submit.
                            </p>
                        </div>
                        <Button
                            disabled={!canUpdate || processing}
                            onClick={onAddRequestedDocument}
                            type="button"
                            variant="outline"
                        >
                            <Plus />
                            Custom request
                        </Button>
                    </div>

                    {missingDocuments.length > 0 ? (
                        <div className="grid gap-3">
                            {missingDocuments.map((item) => {
                                const fieldIndex = allItems.findIndex(
                                    (candidate) =>
                                        checkItemKey(candidate) ===
                                        checkItemKey(item),
                                );
                                const state = itemStates[
                                    checkItemKey(item)
                                ] ?? {
                                    chairNote: item.chairNote ?? '',
                                    status: item.status,
                                };

                                return (
                                    <MissingDocumentRequestRow
                                        canUpdate={canUpdate}
                                        errors={errors}
                                        fieldIndex={fieldIndex}
                                        item={item}
                                        key={checkItemKey(item)}
                                        onNoteChange={(chairNote) =>
                                            onItemStateChange(item, {
                                                chairNote,
                                            })
                                        }
                                        onRemoveRequestedDocument={
                                            onRemoveRequestedDocument
                                        }
                                        onRequestedDocumentLabelChange={
                                            onRequestedDocumentLabelChange
                                        }
                                        onStatusChange={(status) =>
                                            onItemStateChange(item, {
                                                chairNote:
                                                    status === 'none'
                                                        ? ''
                                                        : state.chairNote,
                                                status,
                                            })
                                        }
                                        processing={processing}
                                        state={state}
                                    />
                                );
                            })}
                        </div>
                    ) : (
                        <div className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">
                            No missing document slots remain. Use Custom request
                            if the chair needs another document.
                        </div>
                    )}
                </div>
            </DialogContent>
        </Dialog>
    );
}

function MissingDocumentRequestRow({
    canUpdate,
    errors,
    fieldIndex,
    item,
    onNoteChange,
    onRemoveRequestedDocument,
    onRequestedDocumentLabelChange,
    onStatusChange,
    processing,
    state,
}: {
    canUpdate: boolean;
    errors: Partial<Record<string, string>>;
    fieldIndex: number;
    item: InitialDocumentCheckItem;
    onNoteChange: (chairNote: string) => void;
    onRemoveRequestedDocument: (item: InitialDocumentCheckItem) => void;
    onRequestedDocumentLabelChange: (itemKey: string, label: string) => void;
    onStatusChange: (status: DocumentCheckStatus) => void;
    processing: boolean;
    state: ItemState;
}) {
    const statusOptions = [
        ['none', 'No request'],
        ['missing', 'Request'],
    ] as const;

    return (
        <div className="grid gap-3 rounded-lg border bg-muted/20 p-3">
            <div className="flex items-start justify-between gap-3">
                <div className="grid min-w-0 flex-1 gap-2">
                    {item.isChairRequested ? (
                        <>
                            <Label
                                htmlFor={`requested-document-${item.itemKey}`}
                            >
                                Custom requested document
                            </Label>
                            <Input
                                disabled={!canUpdate || processing}
                                id={`requested-document-${item.itemKey}`}
                                onChange={(event) =>
                                    onRequestedDocumentLabelChange(
                                        item.itemKey,
                                        event.target.value,
                                    )
                                }
                                placeholder="Enter the document title to request."
                                value={item.label}
                            />
                            <InputError
                                message={
                                    errors[`items.${fieldIndex}.label_snapshot`]
                                }
                            />
                        </>
                    ) : (
                        <div className="grid gap-1">
                            <div className="flex flex-wrap items-center gap-2">
                                <p className="text-sm font-medium">
                                    {item.label}
                                </p>
                                <Badge
                                    variant={
                                        item.required ? 'secondary' : 'outline'
                                    }
                                >
                                    {item.required ? 'Required' : 'Optional'}
                                </Badge>
                                <StatusBadge status={state.status} />
                            </div>
                            <p className="text-xs text-muted-foreground">
                                No uploaded file for this document slot.
                            </p>
                        </div>
                    )}
                </div>

                {item.isChairRequested ? (
                    <Button
                        disabled={!canUpdate || processing}
                        onClick={() => onRemoveRequestedDocument(item)}
                        size="icon"
                        type="button"
                        variant="ghost"
                    >
                        <X />
                        <span className="sr-only">
                            Remove requested document
                        </span>
                    </Button>
                ) : null}
            </div>

            <div className="flex flex-wrap gap-2">
                {statusOptions.map(([value, label]) => (
                    <label
                        className={cn(
                            'inline-flex h-8 cursor-pointer items-center gap-2 rounded-md border px-3 text-xs font-medium transition-colors',
                            state.status === value
                                ? 'border-primary bg-primary text-primary-foreground'
                                : 'bg-background hover:bg-accent hover:text-accent-foreground',
                            (!canUpdate || processing) &&
                                'cursor-not-allowed opacity-60',
                        )}
                        key={value}
                    >
                        <input
                            checked={state.status === value}
                            className="sr-only"
                            disabled={!canUpdate || processing}
                            name={`missing_item_status_${fieldIndex}`}
                            onChange={() => onStatusChange(value)}
                            type="radio"
                            value={value}
                        />
                        {label}
                    </label>
                ))}
            </div>

            {state.status === 'missing' ? (
                <div className="grid gap-2">
                    <Label htmlFor={`missing-document-note-${fieldIndex}`}>
                        Request Note
                    </Label>
                    <textarea
                        className="min-h-24 rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                        disabled={!canUpdate || processing}
                        id={`missing-document-note-${fieldIndex}`}
                        onChange={(event) => onNoteChange(event.target.value)}
                        placeholder="Explain why this document is needed."
                        value={state.chairNote}
                    />
                    <InputError
                        message={errors[`items.${fieldIndex}.chair_note`]}
                    />
                </div>
            ) : null}
        </div>
    );
}

function PreviewSkeleton() {
    return (
        <div className="absolute inset-0 flex items-center justify-center bg-background/90">
            <div className="grid w-full max-w-sm gap-3 px-6 text-center">
                <p className="text-sm font-medium">Loading document preview</p>
                <Skeleton className="mx-auto h-4 w-2/3" />
                <Skeleton className="h-64 w-full" />
            </div>
        </div>
    );
}

function checkItemKey(item: InitialDocumentCheckItem): string {
    return `${item.itemType}:${item.itemKey}`;
}

function groupCheckItems(items: InitialDocumentCheckItem[]) {
    const groups = new Map<
        string,
        {
            items: InitialDocumentCheckItem[];
            sectionKey: string;
            sectionTitle: string;
        }
    >();

    for (const item of items) {
        if (!groups.has(item.sectionKey)) {
            groups.set(item.sectionKey, {
                items: [],
                sectionKey: item.sectionKey,
                sectionTitle: item.sectionTitle,
            });
        }

        groups.get(item.sectionKey)?.items.push(item);
    }

    return Array.from(groups.values());
}

function isActionableStatus(status: DocumentCheckStatus): boolean {
    return status === 'returned' || status === 'missing';
}

function buildScreeningSummary(
    items: Array<{
        chairNote: string;
        label: string;
        status: DocumentCheckStatus;
    }>,
): string {
    const actionableItems = items.filter((item) =>
        isActionableStatus(item.status),
    );
    const pendingItems = items.filter((item) => item.status === 'pending');

    if (actionableItems.length === 0) {
        if (pendingItems.length > 0) {
            return 'Submitted documents still need chair review.';
        }

        return 'Completeness screening cleared. The protocol may proceed to routing.';
    }

    return [
        'Required actions identified during completeness screening:',
        ...actionableItems.map((item) => {
            const actionLabel =
                item.status === 'missing' ? 'Required' : 'Revision';
            const note = item.chairNote.trim();

            return `- ${actionLabel}: ${item.label}${note ? ` - ${note}` : ''}`;
        }),
    ].join('\n');
}

function canPreviewDocument(mimeType: string | null): boolean {
    return (
        mimeType === 'application/pdf' ||
        Boolean(mimeType?.startsWith('image/'))
    );
}

function StatusBadge({ status }: { status: DocumentCheckStatus }) {
    const label = {
        accepted: 'Accepted',
        missing: 'Requested',
        none: 'Not submitted',
        pending: 'Pending Review',
        returned: 'Revision',
    }[status];

    const className = {
        accepted:
            'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-300',
        missing:
            'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-300',
        none: 'border-muted-foreground/20 text-muted-foreground',
        pending:
            'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950 dark:text-sky-300',
        returned:
            'border-red-200 bg-red-50 text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-300',
    }[status];

    return (
        <Badge className={className} variant="outline">
            {label}
        </Badge>
    );
}

function FileStatusBadge({ label }: { label: string | null }) {
    return (
        <Badge
            className="w-fit border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950 dark:text-sky-300"
            variant="outline"
        >
            {label ?? 'Revised'}
        </Badge>
    );
}
