import { Form, Head } from '@inertiajs/react';
import { FileText, LogOut, Send } from 'lucide-react';
import {
    logout,
    storeCorrection,
} from '@/actions/App/Http/Controllers/Rec/PublicTrackingController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Protocol = {
    id: number;
    protocolCode: string | null;
    title: string;
    statusLabel: string;
    reviewRouteLabel: string | null;
    needsSubmitterAction: boolean;
    correctionRequests: {
        id: number;
        label: string;
        note: string | null;
        status: string;
        statusLabel: string;
        uploadKey: string;
        fileName: string | null;
    }[];
    files: {
        id: number;
        originalName: string;
        category: string;
        slotKey: string | null;
        status: string;
        statusLabel: string;
    }[];
    events: {
        eventType: string;
        toStatus: string;
        notes: string | null;
        createdAt: string | null;
    }[];
    decisions: {
        id: number;
        resultLabel: string;
        summary: string | null;
        decisionDate: string | null;
    }[];
};

type Submitter = {
    name: string;
    email: string;
    institution: string | null;
};

export default function TrackingShow({
    trackingCode,
    submitter,
    protocols,
}: {
    trackingCode: string;
    submitter: Submitter;
    protocols: Protocol[];
}) {
    return (
        <>
            <Head title="REC Tracking" />
            <main className="min-h-screen bg-background text-foreground">
                <header className="border-b">
                    <div className="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4">
                        <div>
                            <p className="text-sm text-muted-foreground">
                                {trackingCode}
                            </p>
                            <h1 className="text-2xl font-semibold">
                                {submitter.name}
                            </h1>
                        </div>
                        <Form {...logout.form(trackingCode)}>
                            {({ processing }) => (
                                <Button
                                    variant="outline"
                                    type="submit"
                                    disabled={processing}
                                >
                                    <LogOut />
                                    Close
                                </Button>
                            )}
                        </Form>
                    </div>
                </header>
                <div className="mx-auto grid max-w-6xl gap-6 px-4 py-6">
                    {protocols.map((protocol) => (
                        <section
                            key={protocol.id}
                            className="grid gap-5 rounded-md border p-4"
                        >
                            <div className="flex flex-col justify-between gap-3 sm:flex-row">
                                <div>
                                    <p className="text-sm text-muted-foreground">
                                        {protocol.protocolCode}
                                    </p>
                                    <h2 className="text-xl font-semibold">
                                        {protocol.title}
                                    </h2>
                                </div>
                                <div className="text-sm font-medium">
                                    {protocol.statusLabel}
                                </div>
                            </div>

                            <div className="grid gap-4 md:grid-cols-3">
                                <RecordList
                                    title="Files"
                                    items={protocol.files.map((file) =>
                                        file.status === 'revised'
                                            ? `${file.originalName} (${file.statusLabel})`
                                            : file.originalName,
                                    )}
                                />
                                <RecordList
                                    title="History"
                                    items={protocol.events.map(
                                        (event) =>
                                            event.notes || event.toStatus,
                                    )}
                                />
                                <RecordList
                                    title="Decisions"
                                    items={protocol.decisions.map(
                                        (decision) =>
                                            `${decision.resultLabel}${decision.summary ? `: ${decision.summary}` : ''}`,
                                    )}
                                />
                            </div>

                            {protocol.needsSubmitterAction && (
                                <Form
                                    {...storeCorrection.form({
                                        trackingCode,
                                        protocol: protocol.id,
                                    })}
                                    encType="multipart/form-data"
                                    className="grid gap-4 border-t pt-4"
                                >
                                    {({ errors, processing }) => (
                                        <>
                                            <div className="grid gap-2">
                                                <Label
                                                    htmlFor={`note-${protocol.id}`}
                                                >
                                                    Response note
                                                </Label>
                                                <textarea
                                                    id={`note-${protocol.id}`}
                                                    name="pi_response_note"
                                                    className="min-h-24 rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                                                />
                                                <InputError
                                                    message={
                                                        errors.pi_response_note
                                                    }
                                                />
                                            </div>
                                            {protocol.correctionRequests
                                                .length > 0 ? (
                                                <div className="grid gap-3">
                                                    {protocol.correctionRequests.map(
                                                        (request) => (
                                                            <div
                                                                key={request.id}
                                                                className="grid gap-2 rounded-md border p-3"
                                                            >
                                                                <div className="grid gap-1">
                                                                    <Label
                                                                        htmlFor={`docs-${protocol.id}-${request.id}`}
                                                                    >
                                                                        {
                                                                            request.label
                                                                        }
                                                                    </Label>
                                                                    <p className="text-xs text-muted-foreground">
                                                                        {
                                                                            request.statusLabel
                                                                        }
                                                                        {request.fileName
                                                                            ? ` for ${request.fileName}`
                                                                            : ''}
                                                                        {request.note
                                                                            ? `: ${request.note}`
                                                                            : ''}
                                                                    </p>
                                                                </div>
                                                                <Input
                                                                    id={`docs-${protocol.id}-${request.id}`}
                                                                    name={`documents[${request.uploadKey}]`}
                                                                    type="file"
                                                                />
                                                                <InputError
                                                                    message={
                                                                        errors[
                                                                            `documents.${request.uploadKey}`
                                                                        ]
                                                                    }
                                                                />
                                                            </div>
                                                        ),
                                                    )}
                                                </div>
                                            ) : (
                                                <div className="grid gap-2">
                                                    <Label
                                                        htmlFor={`docs-${protocol.id}`}
                                                    >
                                                        Corrected document
                                                    </Label>
                                                    <Input
                                                        id={`docs-${protocol.id}`}
                                                        name="documents[correction]"
                                                        type="file"
                                                    />
                                                    <InputError
                                                        message={
                                                            errors[
                                                                'documents.correction'
                                                            ]
                                                        }
                                                    />
                                                </div>
                                            )}
                                            <Button
                                                type="submit"
                                                disabled={processing}
                                                className="w-fit"
                                            >
                                                <Send />
                                                {processing
                                                    ? 'Submitting'
                                                    : 'Submit correction'}
                                            </Button>
                                        </>
                                    )}
                                </Form>
                            )}
                        </section>
                    ))}
                </div>
            </main>
        </>
    );
}

function RecordList({ title, items }: { title: string; items: string[] }) {
    return (
        <div className="grid gap-2 rounded-md border p-3">
            <div className="flex items-center gap-2 text-sm font-medium">
                <FileText className="size-4" />
                {title}
            </div>
            {items.length > 0 ? (
                <ul className="grid gap-1 text-sm text-muted-foreground">
                    {items.map((item, index) => (
                        <li key={`${item}-${index}`}>{item}</li>
                    ))}
                </ul>
            ) : (
                <p className="text-sm text-muted-foreground">None</p>
            )}
        </div>
    );
}
