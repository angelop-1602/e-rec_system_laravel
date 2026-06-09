import { Form, Head, Link } from '@inertiajs/react';
import { Archive, ClipboardCheck, Route, Send } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { archive, index as chairIndex } from '@/actions/App/Http/Controllers/Rec/ChairQueueController';
import { store as storeDecision } from '@/actions/App/Http/Controllers/Rec/DecisionController';
import { store as storeRouting } from '@/actions/App/Http/Controllers/Rec/ChairRoutingController';
import { store as storeScreening } from '@/actions/App/Http/Controllers/Rec/ChairScreeningController';

type Protocol = {
    id: number;
    protocolCode: string | null;
    title: string;
    statusLabel: string;
    reviewRouteLabel: string | null;
    submitter: {
        name: string;
        email: string;
        contactNumber: string;
        institution: string | null;
        department: string | null;
    };
    payload: Record<string, unknown>;
    currentVersionNumber: number | null;
    currentApprovedVersionNumber: number | null;
    submissions: {
        id: number;
        submissionKind: string;
        submissionNumber: number;
        protocolVersionNumber: number;
        status: string;
        submittedAt: string | null;
        closedAt: string | null;
    }[];
    protocolVersions: {
        id: number;
        versionNumber: number;
        status: string;
        approvedAt: string | null;
        previousVersionId: number | null;
        nextVersionId: number | null;
    }[];
    files: { id: number; originalName: string; category: string; folderType: string; slotKey: string | null; documentType: string | null; versionLabel: string | null }[];
    events: { eventType: string; toStatus: string; notes: string | null; createdAt: string | null }[];
    assignments: { id: number; reviewerName: string; reviewRoute: string; reviewKind: string; status: string; dueAt: string | null }[];
    decisions: { id: number; resultLabel: string; summary: string | null; decisionDate: string | null }[];
};

export default function ChairProtocolShow({ protocol }: { protocol: Protocol }) {
    return (
        <>
            <Head title={protocol.title} />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <div className="flex flex-col justify-between gap-3 rounded-xl border border-sidebar-border/70 p-4 sm:flex-row sm:items-start dark:border-sidebar-border">
                    <div>
                        <p className="text-sm text-muted-foreground">{protocol.protocolCode}</p>
                        <h1 className="text-2xl font-semibold">{protocol.title}</h1>
                        <p className="text-sm text-muted-foreground">{protocol.statusLabel} / {protocol.reviewRouteLabel || 'Unrouted'}</p>
                    </div>
                    <Button variant="outline" asChild>
                        <Link href={chairIndex.url()}>Back</Link>
                    </Button>
                </div>

                <section className="grid gap-4 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <h2 className="text-lg font-semibold">Submitter</h2>
                    <dl className="grid gap-3 text-sm md:grid-cols-3">
                        <Info label="Name" value={protocol.submitter.name} />
                        <Info label="Email" value={protocol.submitter.email} />
                        <Info label="Contact" value={protocol.submitter.contactNumber} />
                        <Info label="Institution" value={protocol.submitter.institution} />
                        <Info label="Department" value={protocol.submitter.department} />
                    </dl>
                </section>

                <div className="grid gap-6 xl:grid-cols-2">
                    <section className="grid gap-4 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                        <h2 className="text-lg font-semibold">Submission History</h2>
                        <RecordRows
                            rows={protocol.submissions.map((submission) => (
                                `SUB_${String(submission.submissionNumber).padStart(3, '0')} / ${formatToken(submission.submissionKind)} / V${submission.protocolVersionNumber} / ${formatToken(submission.status)}`
                            ))}
                        />
                    </section>

                    <section className="grid gap-4 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                        <h2 className="text-lg font-semibold">Protocol Versions</h2>
                        <dl className="grid gap-2 text-sm">
                            <Info label="Current version" value={protocol.currentVersionNumber ? `V${protocol.currentVersionNumber}` : null} />
                            <Info label="Current approved version" value={protocol.currentApprovedVersionNumber ? `V${protocol.currentApprovedVersionNumber}` : null} />
                        </dl>
                        <RecordRows
                            rows={protocol.protocolVersions.map((version) => (
                                `V${version.versionNumber} / ${formatToken(version.status)}${version.approvedAt ? ' / approved' : ''}`
                            ))}
                        />
                    </section>
                </div>

                <section className="grid gap-4 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <h2 className="text-lg font-semibold">Files</h2>
                    <div className="grid gap-2 text-sm">
                        {protocol.files.map((file) => (
                            <div key={file.id} className="flex justify-between gap-3 rounded-md border px-3 py-2">
                                <span>{file.originalName}</span>
                                <span className="text-muted-foreground">{file.versionLabel ? `${file.versionLabel} / ` : ''}{formatToken(file.folderType)}</span>
                            </div>
                        ))}
                    </div>
                </section>

                <div className="grid gap-6 xl:grid-cols-3">
                    <section className="grid gap-4 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                        <div className="flex items-center gap-2">
                            <ClipboardCheck className="size-5" />
                            <h2 className="text-lg font-semibold">Completeness</h2>
                        </div>
                        <Form {...storeScreening.form(protocol.id)} className="grid gap-3">
                            {({ errors, processing }) => (
                                <>
                                    <Select name="action" label="Action" options={[
                                        ['accept', 'Accept'],
                                        ['return_for_changes', 'Return for changes'],
                                    ]} error={errors.action} />
                                    <Textarea name="summary_note" label="Chair note" error={errors.summary_note} />
                                    <Button type="submit" disabled={processing}>
                                        <Send />
                                        Save
                                    </Button>
                                </>
                            )}
                        </Form>
                    </section>

                    <section className="grid gap-4 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                        <div className="flex items-center gap-2">
                            <Route className="size-5" />
                            <h2 className="text-lg font-semibold">Routing</h2>
                        </div>
                        <Form {...storeRouting.form(protocol.id)} className="grid gap-3">
                            {({ errors, processing }) => (
                                <>
                                    <Select name="review_route" label="Route" options={[
                                        ['exempted', 'Exempted'],
                                        ['expedited', 'Expedited'],
                                        ['full_board', 'Full board'],
                                    ]} error={errors.review_route} />
                                    <Select name="review_kind" label="Review form" options={[
                                        ['form_04a', 'Form 04A'],
                                        ['form_06b_human', 'Form 06B Human'],
                                        ['form_06b_iacuc', 'Form 06B IACUC'],
                                        ['form_06c', 'Form 06C'],
                                    ]} error={errors.review_kind} />
                                    <Field name="reviewer_ids[]" label="Reviewer user ID" error={errors['reviewer_ids.0'] || errors.reviewer_ids} />
                                    <Field name="due_at" label="Due date" type="date" error={errors.due_at} />
                                    <Button type="submit" disabled={processing}>
                                        <Send />
                                        Assign
                                    </Button>
                                </>
                            )}
                        </Form>
                    </section>

                    <section className="grid gap-4 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                        <h2 className="text-lg font-semibold">Decision</h2>
                        <Form {...storeDecision.form(protocol.id)} className="grid gap-3">
                            {({ errors, processing }) => (
                                <>
                                    <Select name="decision_result" label="Result" options={[
                                        ['qualified_for_exemption', 'Qualified for Exemption'],
                                        ['unqualified_for_exemption', 'Unqualified for Exemption'],
                                        ['approved', 'Approved'],
                                        ['minor_modifications_required', 'Minor Modifications Required'],
                                        ['major_modifications_required', 'Major Modifications Required'],
                                        ['disapproved', 'Disapproved'],
                                    ]} error={errors.decision_result} />
                                    <Field name="decision_date" label="Decision date" type="date" error={errors.decision_date} />
                                    <Field name="meeting_date" label="Meeting date" type="date" error={errors.meeting_date} />
                                    <Textarea name="summary" label="Summary" error={errors.summary} />
                                    <Button type="submit" disabled={processing}>
                                        <Send />
                                        Issue
                                    </Button>
                                </>
                            )}
                        </Form>
                    </section>
                </div>

                <section className="grid gap-4 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <h2 className="text-lg font-semibold">Assignments</h2>
                    <RecordRows rows={protocol.assignments.map((assignment) => `${assignment.reviewerName} / ${assignment.reviewKind} / ${assignment.status}`)} />
                </section>

                <section className="grid gap-4 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <h2 className="text-lg font-semibold">Decisions</h2>
                    <RecordRows rows={protocol.decisions.map((decision) => `${decision.resultLabel}${decision.summary ? `: ${decision.summary}` : ''}`)} />
                </section>

                <Form {...archive.form(protocol.id)}>
                    {({ processing }) => (
                        <Button variant="outline" type="submit" disabled={processing} className="w-fit">
                            <Archive />
                            Archive
                        </Button>
                    )}
                </Form>
            </div>
        </>
    );
}

ChairProtocolShow.layout = {
    breadcrumbs: [
        {
            title: 'Chair Workspace',
            href: chairIndex(),
        },
    ],
};

function Info({ label, value }: { label: string; value: string | null }) {
    return (
        <div>
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="font-medium">{value || 'None'}</dd>
        </div>
    );
}

function Field({ name, label, type = 'text', error }: { name: string; label: string; type?: string; error?: string }) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={name}>{label}</Label>
            <Input id={name} name={name} type={type} />
            <InputError message={error} />
        </div>
    );
}

function Textarea({ name, label, error }: { name: string; label: string; error?: string }) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={name}>{label}</Label>
            <textarea
                id={name}
                name={name}
                className="min-h-20 rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
            />
            <InputError message={error} />
        </div>
    );
}

function Select({
    name,
    label,
    options,
    error,
}: {
    name: string;
    label: string;
    options: [string, string][];
    error?: string;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={name}>{label}</Label>
            <select id={name} name={name} defaultValue="" className="h-9 rounded-md border border-input bg-background px-3 text-sm shadow-xs">
                <option value="" disabled />
                {options.map(([value, optionLabel]) => (
                    <option key={value} value={value}>
                        {optionLabel}
                    </option>
                ))}
            </select>
            <InputError message={error} />
        </div>
    );
}

function RecordRows({ rows }: { rows: string[] }) {
    return rows.length > 0 ? (
        <div className="grid gap-2 text-sm">
            {rows.map((row, index) => (
                <div key={`${row}-${index}`} className="rounded-md border px-3 py-2">
                    {row}
                </div>
            ))}
        </div>
    ) : (
        <p className="text-sm text-muted-foreground">None</p>
    );
}

function formatToken(value: string) {
    return value
        .split('_')
        .filter(Boolean)
        .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
        .join(' ');
}
