import { Form, Head, Link } from '@inertiajs/react';
import { Send } from 'lucide-react';
import { store as storeReview } from '@/actions/App/Http/Controllers/Rec/ReviewerAssignmentController';
import { index as reviewerIndex } from '@/actions/App/Http/Controllers/Rec/ReviewerDashboardController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';

type Assignment = {
    id: number;
    protocolCode: string | null;
    title: string;
    submitterName: string;
    reviewRouteLabel: string;
    reviewKind: string;
    status: string;
    payload: Record<string, unknown>;
    files: { id: number; originalName: string; category: string; slotKey: string | null }[];
};

export default function ReviewerShow({ assignment }: { assignment: Assignment }) {
    return (
        <>
            <Head title={assignment.title} />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <div className="flex flex-col justify-between gap-3 rounded-xl border border-sidebar-border/70 p-4 sm:flex-row sm:items-start dark:border-sidebar-border">
                    <div>
                        <p className="text-sm text-muted-foreground">{assignment.protocolCode} / {assignment.reviewRouteLabel}</p>
                        <h1 className="text-2xl font-semibold">{assignment.title}</h1>
                        <p className="text-sm text-muted-foreground">{assignment.submitterName}</p>
                    </div>
                    <Button variant="outline" asChild>
                        <Link href={reviewerIndex.url()}>Back</Link>
                    </Button>
                </div>

                <section className="grid gap-3 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <h2 className="text-lg font-semibold">Files</h2>
                    {assignment.files.length > 0 ? assignment.files.map((file) => (
                        <div key={file.id} className="rounded-md border px-3 py-2 text-sm">
                            {file.originalName}
                        </div>
                    )) : (
                        <p className="text-sm text-muted-foreground">No files are attached to this assignment.</p>
                    )}
                </section>

                <section className="grid gap-4 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <h2 className="text-lg font-semibold">Review Form</h2>
                    <Form {...storeReview.form(assignment.id)} className="grid gap-4">
                        {({ errors, processing }) => (
                            <>
                                <Select name="recommendation" label="Recommendation" options={[
                                    ['qualified_for_exemption', 'Qualified for Exemption'],
                                    ['unqualified_for_exemption', 'Unqualified for Exemption'],
                                    ['approved', 'Approved'],
                                    ['minor_modifications_required', 'Minor Modifications Required'],
                                    ['major_modifications_required', 'Major Modifications Required'],
                                    ['disapproved', 'Disapproved'],
                                ]} error={errors.recommendation} />
                                <Textarea name="payload[summary]" label="Review summary" error={errors['payload.summary']} />
                                <Textarea name="issues[0][issue]" label="Issue" error={errors['issues.0.issue']} />
                                <Textarea name="issues[0][evidence]" label="Evidence" error={errors['issues.0.evidence']} />
                                <Textarea name="issues[0][required_action]" label="Required action" error={errors['issues.0.required_action']} />
                                <label className="flex items-center gap-3 text-sm">
                                    <input type="checkbox" name="is_final" value="1" className="size-4 rounded border" />
                                    Final review
                                </label>
                                <Button type="submit" disabled={processing} className="w-fit">
                                    <Send />
                                    Submit review
                                </Button>
                            </>
                        )}
                    </Form>
                </section>
            </div>
        </>
    );
}

ReviewerShow.layout = {
    breadcrumbs: [
        {
            title: 'Reviewer Workspace',
            href: reviewerIndex(),
        },
    ],
};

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
