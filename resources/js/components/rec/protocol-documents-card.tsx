import { ChevronDown, Eye, FileText } from 'lucide-react';
import { useMemo, useState } from 'react';

import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Skeleton } from '@/components/ui/skeleton';
import { cn } from '@/lib/utils';

import type {
    DocumentCheckStatus,
    InitialDocumentCheckItem,
} from './initial-submission-check-card';

type DocumentDisplayStatus = DocumentCheckStatus | 'revised';

type ProcessDocuments = {
    id: string;
    isActive: boolean;
    items: InitialDocumentCheckItem[];
    title: string;
};

export default function ProtocolDocumentsCard({
    items,
    processTitle,
}: {
    items: InitialDocumentCheckItem[];
    processTitle: string;
}) {
    const submittedItems = useMemo(
        () => items.filter((item) => item.fileId && item.fileName),
        [items],
    );
    const processes = useMemo<ProcessDocuments[]>(
        () => [
            {
                id: 'current-process',
                isActive: true,
                items: submittedItems,
                title: processTitle,
            },
        ],
        [processTitle, submittedItems],
    );
    const [openProcessIds, setOpenProcessIds] = useState<string[]>(() =>
        processes
            .filter((process) => process.isActive)
            .map((process) => process.id),
    );
    const [previewOpen, setPreviewOpen] = useState(false);
    const [selectedDocumentKey, setSelectedDocumentKey] = useState<
        string | null
    >(null);
    const [loadedPreviewKey, setLoadedPreviewKey] = useState<string | null>(
        null,
    );
    const previewDocuments = processes.flatMap((process) => process.items);
    const selectedDocument = useMemo(() => {
        if (previewDocuments.length === 0) {
            return null;
        }

        return (
            previewDocuments.find(
                (item) => documentKey(item) === selectedDocumentKey,
            ) ?? previewDocuments[0]
        );
    }, [previewDocuments, selectedDocumentKey]);

    function toggleProcess(processId: string, open: boolean) {
        setOpenProcessIds((current) =>
            open
                ? Array.from(new Set([...current, processId]))
                : current.filter((id) => id !== processId),
        );
    }

    function openPreview(item: InitialDocumentCheckItem) {
        setLoadedPreviewKey(null);
        setSelectedDocumentKey(documentKey(item));
        setPreviewOpen(true);
    }

    return (
        <Card className="gap-5">
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    <FileText className="size-5" />
                    Protocol Documents
                </CardTitle>
                <CardDescription>
                    Submitted documents for the active REC process.
                </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-3">
                {processes.map((process) => (
                    <Collapsible
                        key={process.id}
                        onOpenChange={(open) => toggleProcess(process.id, open)}
                        open={openProcessIds.includes(process.id)}
                    >
                        <div className="overflow-hidden rounded-lg border">
                            <CollapsibleTrigger asChild>
                                <button
                                    className="flex w-full items-center justify-between gap-3 px-4 py-3 text-left transition hover:bg-muted/50"
                                    type="button"
                                >
                                    <div className="grid min-w-0 gap-1">
                                        <div className="flex min-w-0 flex-wrap items-center gap-2">
                                            <h3 className="text-sm font-semibold">
                                                {process.title}
                                            </h3>
                                            {process.isActive ? (
                                                <Badge variant="secondary">
                                                    Current
                                                </Badge>
                                            ) : null}
                                        </div>
                                        <p className="text-xs text-muted-foreground">
                                            {process.items.length}{' '}
                                            {process.items.length === 1
                                                ? 'document'
                                                : 'documents'}{' '}
                                            submitted
                                        </p>
                                    </div>
                                    <ChevronDown
                                        className={cn(
                                            'size-4 shrink-0 text-muted-foreground transition-transform',
                                            openProcessIds.includes(
                                                process.id,
                                            ) && 'rotate-180',
                                        )}
                                    />
                                </button>
                            </CollapsibleTrigger>
                            <CollapsibleContent>
                                <div className="grid gap-2 border-t p-3">
                                    {process.items.length > 0 ? (
                                        process.items.map((item) => (
                                            <button
                                                className="flex items-center justify-between gap-3 rounded-md border bg-muted/20 p-3 text-left transition hover:bg-muted/50"
                                                key={documentKey(item)}
                                                onClick={() =>
                                                    openPreview(item)
                                                }
                                                type="button"
                                            >
                                                <div className="min-w-0 flex-1">
                                                    <p className="text-sm leading-snug font-medium break-words">
                                                        {item.label}
                                                    </p>
                                                </div>
                                                <div className="flex shrink-0 items-center gap-2">
                                                    <StatusBadge
                                                        status={displayStatus(
                                                            item,
                                                        )}
                                                    />
                                                    <Eye className="size-4 text-muted-foreground" />
                                                </div>
                                            </button>
                                        ))
                                    ) : (
                                        <p className="rounded-md border border-dashed p-3 text-sm text-muted-foreground">
                                            No submitted documents for this
                                            process.
                                        </p>
                                    )}
                                </div>
                            </CollapsibleContent>
                        </div>
                    </Collapsible>
                ))}
            </CardContent>

            <DocumentPreviewDialog
                document={selectedDocument}
                documents={previewDocuments}
                loadedPreviewKey={loadedPreviewKey}
                onLoadedPreviewKeyChange={setLoadedPreviewKey}
                onOpenChange={setPreviewOpen}
                onSelectedDocumentKeyChange={(key) => {
                    setLoadedPreviewKey(null);
                    setSelectedDocumentKey(key);
                }}
                open={previewOpen}
                selectedDocumentKey={selectedDocumentKey}
            />
        </Card>
    );
}

function DocumentPreviewDialog({
    document,
    documents,
    loadedPreviewKey,
    onLoadedPreviewKeyChange,
    onOpenChange,
    onSelectedDocumentKeyChange,
    open,
    selectedDocumentKey,
}: {
    document: InitialDocumentCheckItem | null;
    documents: InitialDocumentCheckItem[];
    loadedPreviewKey: string | null;
    onLoadedPreviewKeyChange: (key: string | null) => void;
    onOpenChange: (open: boolean) => void;
    onSelectedDocumentKeyChange: (key: string) => void;
    open: boolean;
    selectedDocumentKey: string | null;
}) {
    const selectedKey = document ? documentKey(document) : null;
    const canPreview = Boolean(
        document?.fileUrl && canPreviewDocument(document.mimeType),
    );
    const isPreviewLoading = Boolean(
        open && canPreview && selectedKey && loadedPreviewKey !== selectedKey,
    );

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="grid h-[min(92vh,900px)] w-[calc(100vw-1rem)] max-w-[calc(100vw-1rem)] grid-rows-[auto_minmax(0,1fr)] gap-0 overflow-hidden p-0 sm:w-[calc(100vw-3rem)] sm:max-w-[calc(100vw-3rem)] 2xl:w-[1320px] 2xl:max-w-[1320px]">
                <DialogHeader className="border-b px-6 py-4">
                    <DialogTitle>
                        {document?.label ?? 'Document Preview'}
                    </DialogTitle>
                    <DialogDescription>
                        Read-only preview of submitted protocol documents.
                    </DialogDescription>
                </DialogHeader>

                <div className="grid min-h-0 overflow-hidden md:grid-cols-[minmax(0,1fr)_22rem]">
                    <div className="min-h-0 overflow-hidden border-b bg-muted/20 p-3 md:border-r md:border-b-0">
                        {document?.fileUrl && canPreview ? (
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
                                        key={selectedKey}
                                        onError={() =>
                                            onLoadedPreviewKeyChange(
                                                selectedKey,
                                            )
                                        }
                                        onLoad={() =>
                                            onLoadedPreviewKeyChange(
                                                selectedKey,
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
                                        key={selectedKey}
                                        onLoad={() =>
                                            onLoadedPreviewKeyChange(
                                                selectedKey,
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
                            <div className="flex h-full flex-col items-center justify-center gap-3 rounded-lg border border-dashed bg-background p-8 text-center">
                                <FileText className="size-8 text-muted-foreground" />
                                <p className="text-sm font-medium">
                                    Preview is not available for this document.
                                </p>
                            </div>
                        )}
                    </div>

                    <aside className="min-h-0 overflow-y-auto bg-background p-3">
                        <div className="grid gap-2">
                            {documents.map((candidate) => {
                                const candidateKey = documentKey(candidate);
                                const isActive =
                                    candidateKey ===
                                    (selectedDocumentKey ?? selectedKey);

                                return (
                                    <button
                                        className={cn(
                                            'grid gap-2 rounded-lg border p-3 text-left transition',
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
                                        <div className="flex items-start justify-between gap-3">
                                            <span className="text-sm font-medium">
                                                {candidate.label}
                                            </span>
                                            <StatusBadge
                                                status={displayStatus(
                                                    candidate,
                                                )}
                                            />
                                        </div>
                                    </button>
                                );
                            })}
                        </div>
                    </aside>
                </div>
            </DialogContent>
        </Dialog>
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

function documentKey(item: InitialDocumentCheckItem): string {
    return `${item.itemType}:${item.itemKey}`;
}

function canPreviewDocument(mimeType: string | null): boolean {
    return (
        mimeType === 'application/pdf' ||
        Boolean(mimeType?.startsWith('image/'))
    );
}

function displayStatus(item: InitialDocumentCheckItem): DocumentDisplayStatus {
    return item.fileStatus === 'revised' ? 'revised' : item.status;
}

function StatusBadge({ status }: { status: DocumentDisplayStatus }) {
    const label = {
        accepted: 'Accepted',
        missing: 'Missing',
        none: 'Not needed',
        pending: 'Pending Review',
        revised: 'Revised',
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
        revised:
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
