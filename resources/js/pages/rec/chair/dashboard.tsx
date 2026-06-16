import { Head, Link } from '@inertiajs/react';
import { AlertCircle, ArrowRight, ClipboardList, FileCheck2, Inbox, Route } from 'lucide-react';
import { index as chairDashboard } from '@/actions/App/Http/Controllers/Rec/ChairDashboardController';
import { index as chairDecisions } from '@/actions/App/Http/Controllers/Rec/ChairDecisionMonitoringController';
import { index as chairProtocols, show as chairShow } from '@/actions/App/Http/Controllers/Rec/ChairQueueController';
import { index as chairReviews } from '@/actions/App/Http/Controllers/Rec/ChairReviewMonitoringController';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

type OverviewItem = {
    label: string;
    value: number;
    description: string;
};

type Bucket = {
    key: string;
    label: string;
    count: number;
};

type ActionItem = {
    label: string;
    count: number;
    href: string;
};

type RecentProtocol = {
    id: number;
    protocolCode: string | null;
    title: string;
    statusLabel: string;
    reviewRouteLabel: string | null;
    submitterName: string | null;
    submittedAt: string | null;
    assignmentCount: number;
    decisionCount: number;
};

type Props = {
    overview: OverviewItem[];
    workflowBuckets: Bucket[];
    routeBuckets: Bucket[];
    reviewWorkload: Bucket[];
    actionItems: ActionItem[];
    recentProtocols: RecentProtocol[];
};

export default function ChairDashboard({
    overview,
    workflowBuckets,
    routeBuckets,
    reviewWorkload,
    actionItems,
    recentProtocols,
}: Props) {
    return (
        <>
            <Head title="REC Chair Overview" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto p-4">
                <header className="flex flex-col justify-between gap-3 border-b pb-4 md:flex-row md:items-end">
                    <div>
                        <h1 className="text-2xl font-semibold">REC Chair Overview</h1>
                        <p className="text-sm text-muted-foreground">Current REC workload and chair action points</p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" size="sm" asChild>
                            <Link href={chairProtocols()}>
                                <Inbox />
                                Protocol Queue
                            </Link>
                        </Button>
                        <Button variant="outline" size="sm" asChild>
                            <Link href={chairReviews()}>
                                <ClipboardList />
                                Reviews
                            </Link>
                        </Button>
                        <Button variant="outline" size="sm" asChild>
                            <Link href={chairDecisions()}>
                                <FileCheck2 />
                                Decisions
                            </Link>
                        </Button>
                    </div>
                </header>

                <section className="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                    {overview.map((item) => (
                        <div key={item.label} className="rounded-lg border p-4">
                            <div className="text-sm text-muted-foreground">{item.label}</div>
                            <div className="mt-2 text-3xl font-semibold tabular-nums">{item.value}</div>
                            <div className="mt-1 text-xs text-muted-foreground">{item.description}</div>
                        </div>
                    ))}
                </section>

                <div className="grid gap-4 xl:grid-cols-[minmax(0,1fr)_360px]">
                    <section className="rounded-lg border">
                        <div className="flex items-center justify-between gap-3 border-b px-4 py-3">
                            <div>
                                <h2 className="font-semibold">Recent Protocols</h2>
                                <p className="text-xs text-muted-foreground">Latest verified case activity</p>
                            </div>
                            <Button variant="ghost" size="sm" asChild>
                                <Link href={chairProtocols()}>
                                    View all
                                    <ArrowRight />
                                </Link>
                            </Button>
                        </div>
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead className="bg-muted/50 text-left">
                                    <tr>
                                        <th className="px-4 py-3 font-medium">Protocol</th>
                                        <th className="px-4 py-3 font-medium">PI</th>
                                        <th className="px-4 py-3 font-medium">Status</th>
                                        <th className="px-4 py-3 font-medium">Activity</th>
                                        <th className="px-4 py-3 font-medium" />
                                    </tr>
                                </thead>
                                <tbody>
                                    {recentProtocols.length > 0 ? recentProtocols.map((protocol) => (
                                        <tr key={protocol.id} className="border-t">
                                            <td className="px-4 py-3">
                                                <div className="font-medium">{protocol.title}</div>
                                                <div className="text-muted-foreground">{protocol.protocolCode || 'No REC code'}</div>
                                            </td>
                                            <td className="px-4 py-3">{protocol.submitterName || 'None'}</td>
                                            <td className="px-4 py-3">
                                                <div>{protocol.statusLabel}</div>
                                                <div className="text-muted-foreground">{protocol.reviewRouteLabel || 'Unrouted'}</div>
                                            </td>
                                            <td className="px-4 py-3 text-muted-foreground">
                                                {protocol.assignmentCount} reviews / {protocol.decisionCount} decisions
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                <Button variant="outline" size="sm" asChild>
                                                    <Link href={chairShow.url(protocol.id)}>Open</Link>
                                                </Button>
                                            </td>
                                        </tr>
                                    )) : (
                                        <tr className="border-t">
                                            <td className="px-4 py-8 text-center text-muted-foreground" colSpan={5}>
                                                No verified protocols yet.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <aside className="grid gap-4">
                        <MetricPanel title="Chair Actions" icon={AlertCircle} rows={actionItems.map((item) => ({
                            key: item.label,
                            label: item.label,
                            count: item.count,
                            href: item.href,
                        }))} />
                        <MetricPanel title="Workflow" rows={workflowBuckets} />
                        <MetricPanel title="Review Routes" icon={Route} rows={routeBuckets} />
                        <MetricPanel title="Reviewer Workload" icon={ClipboardList} rows={reviewWorkload} />
                    </aside>
                </div>
            </div>
        </>
    );
}

ChairDashboard.layout = {
    breadcrumbs: [
        {
            title: 'REC Chair',
            href: chairDashboard(),
        },
    ],
};

function MetricPanel({
    title,
    rows,
    icon: Icon,
}: {
    title: string;
    rows: (Bucket & { href?: string })[];
    icon?: typeof AlertCircle;
}) {
    return (
        <section className="rounded-lg border">
            <div className="flex items-center gap-2 border-b px-4 py-3">
                {Icon && <Icon className="size-4" />}
                <h2 className="font-semibold">{title}</h2>
            </div>
            <div className="grid gap-2 p-3">
                {rows.map((row) => {
                    const content = (
                        <div className="flex items-center justify-between gap-3 rounded-md px-2 py-1.5 text-sm hover:bg-muted/60">
                            <span>{row.label}</span>
                            <Badge variant={row.count > 0 ? 'secondary' : 'outline'}>{row.count}</Badge>
                        </div>
                    );

                    return row.href ? (
                        <Link key={row.key} href={row.href}>
                            {content}
                        </Link>
                    ) : (
                        <div key={row.key}>{content}</div>
                    );
                })}
            </div>
        </section>
    );
}
