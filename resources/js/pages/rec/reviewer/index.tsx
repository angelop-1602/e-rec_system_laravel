import { Head, Link } from '@inertiajs/react';
import { ClipboardList } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { index as reviewerIndex, show as reviewerShow } from '@/actions/App/Http/Controllers/Rec/ReviewerDashboardController';

type Assignment = {
    id: number;
    protocolCode: string | null;
    title: string;
    submitterName: string;
    reviewRouteLabel: string;
    reviewKind: string;
    status: string;
    dueAt: string | null;
};

export default function ReviewerIndex({ assignments }: { assignments: Assignment[] }) {
    return (
        <>
            <Head title="REC Reviewer" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <div className="flex flex-col justify-between gap-3 rounded-xl border border-sidebar-border/70 p-4 md:flex-row md:items-center dark:border-sidebar-border">
                    <div className="flex items-center gap-3">
                    <ClipboardList className="size-6" />
                    <div>
                        <h1 className="text-2xl font-semibold">Reviewer Assignments</h1>
                        <p className="text-sm text-muted-foreground">{assignments.length} assigned protocols</p>
                    </div>
                    </div>
                </div>
                <div className="grid gap-3">
                    {assignments.length > 0 ? assignments.map((assignment) => (
                        <section key={assignment.id} className="flex flex-col justify-between gap-3 rounded-xl border border-sidebar-border/70 p-4 sm:flex-row sm:items-center dark:border-sidebar-border">
                            <div>
                                <p className="text-sm text-muted-foreground">{assignment.protocolCode} / {assignment.reviewRouteLabel}</p>
                                <h2 className="font-semibold">{assignment.title}</h2>
                                <p className="text-sm text-muted-foreground">{assignment.submitterName}</p>
                            </div>
                            <Button variant="outline" asChild>
                                <Link href={reviewerShow.url(assignment.id)}>Open</Link>
                            </Button>
                        </section>
                    )) : (
                        <section className="rounded-xl border border-sidebar-border/70 p-8 text-center text-sm text-muted-foreground dark:border-sidebar-border">
                            No reviewer assignments are waiting.
                        </section>
                    )}
                </div>
            </div>
        </>
    );
}

ReviewerIndex.layout = {
    breadcrumbs: [
        {
            title: 'Reviewer Workspace',
            href: reviewerIndex(),
        },
    ],
};
