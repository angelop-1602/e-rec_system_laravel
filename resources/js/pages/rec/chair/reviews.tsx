import { Head, Link } from '@inertiajs/react';
import { AlertTriangle, ClipboardList } from 'lucide-react';
import { index as chairDashboard } from '@/actions/App/Http/Controllers/Rec/ChairDashboardController';
import { show as chairShow } from '@/actions/App/Http/Controllers/Rec/ChairQueueController';
import { index as chairReviews } from '@/actions/App/Http/Controllers/Rec/ChairReviewMonitoringController';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

type SummaryItem = {
    key: string;
    label: string;
    count: number;
};

type Assignment = {
    id: number;
    protocolId: number;
    protocolCode: string | null;
    title: string;
    submitterName: string | null;
    reviewerName: string;
    reviewerEmail: string;
    reviewRouteLabel: string;
    reviewKind: string;
    status: string;
    statusLabel: string;
    dueAt: string | null;
    submittedAt: string | null;
    isOverdue: boolean;
};

export default function ChairReviews({ summary, assignments }: { summary: SummaryItem[]; assignments: Assignment[] }) {
    return (
        <>
            <Head title="Review Monitoring" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto p-4">
                <header className="flex flex-col justify-between gap-3 border-b pb-4 md:flex-row md:items-end">
                    <div className="flex items-center gap-3">
                        <ClipboardList className="size-6" />
                        <div>
                            <h1 className="text-2xl font-semibold">Review Monitoring</h1>
                            <p className="text-sm text-muted-foreground">{assignments.length} reviewer assignments</p>
                        </div>
                    </div>
                    <Button variant="outline" size="sm" asChild>
                        <Link href={chairDashboard()}>Overview</Link>
                    </Button>
                </header>

                <section className="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                    {summary.map((item) => (
                        <div key={item.key} className="rounded-lg border p-4">
                            <div className="text-sm text-muted-foreground">{item.label}</div>
                            <div className="mt-2 text-2xl font-semibold tabular-nums">{item.count}</div>
                        </div>
                    ))}
                </section>

                <section className="overflow-hidden rounded-lg border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th className="px-4 py-3 font-medium">Protocol</th>
                                <th className="px-4 py-3 font-medium">Reviewer</th>
                                <th className="px-4 py-3 font-medium">Review</th>
                                <th className="px-4 py-3 font-medium">Due</th>
                                <th className="px-4 py-3 font-medium" />
                            </tr>
                        </thead>
                        <tbody>
                            {assignments.length > 0 ? assignments.map((assignment) => (
                                <tr key={assignment.id} className="border-t">
                                    <td className="px-4 py-3">
                                        <div className="font-medium">{assignment.title}</div>
                                        <div className="text-muted-foreground">{assignment.protocolCode || 'No REC code'} / {assignment.submitterName || 'No PI'}</div>
                                    </td>
                                    <td className="px-4 py-3">
                                        <div>{assignment.reviewerName}</div>
                                        <div className="text-muted-foreground">{assignment.reviewerEmail}</div>
                                    </td>
                                    <td className="px-4 py-3">
                                        <div>{assignment.reviewRouteLabel} / {assignment.reviewKind}</div>
                                        <div className="mt-1">
                                            <Badge variant={assignment.status === 'submitted' ? 'secondary' : 'outline'}>{assignment.statusLabel}</Badge>
                                        </div>
                                    </td>
                                    <td className="px-4 py-3">
                                        <div className="flex items-center gap-2">
                                            {assignment.isOverdue && <AlertTriangle className="size-4 text-destructive" />}
                                            <span>{formatDate(assignment.dueAt)}</span>
                                        </div>
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        <Button variant="outline" size="sm" asChild>
                                            <Link href={chairShow.url(assignment.protocolId)}>Open</Link>
                                        </Button>
                                    </td>
                                </tr>
                            )) : (
                                <tr className="border-t">
                                    <td className="px-4 py-8 text-center text-muted-foreground" colSpan={5}>
                                        No reviewer assignments are recorded.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </section>
            </div>
        </>
    );
}

ChairReviews.layout = {
    breadcrumbs: [
        {
            title: 'REC Chair',
            href: chairDashboard(),
        },
        {
            title: 'Review Monitoring',
            href: chairReviews(),
        },
    ],
};

function formatDate(value: string | null) {
    if (!value) {
        return 'No due date';
    }

    return new Intl.DateTimeFormat(undefined, {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    }).format(new Date(value));
}
