import { Head, Link } from '@inertiajs/react';
import { FileCheck2 } from 'lucide-react';
import { index as chairDashboard } from '@/actions/App/Http/Controllers/Rec/ChairDashboardController';
import { index as chairDecisions } from '@/actions/App/Http/Controllers/Rec/ChairDecisionMonitoringController';
import { show as chairShow } from '@/actions/App/Http/Controllers/Rec/ChairQueueController';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

type SummaryItem = {
    key: string;
    label: string;
    count: number;
};

type PendingProtocol = {
    id: number;
    protocolCode: string | null;
    title: string;
    statusLabel: string;
    reviewRouteLabel: string | null;
    submitterName: string | null;
    assignmentCount: number;
};

type Decision = {
    id: number;
    protocolId: number;
    protocolCode: string | null;
    title: string;
    submitterName: string | null;
    reviewRouteLabel: string;
    result: string;
    resultLabel: string;
    decisionDate: string | null;
    issuedAt: string | null;
};

export default function ChairDecisions({
    summary,
    pendingProtocols,
    decisions,
}: {
    summary: SummaryItem[];
    pendingProtocols: PendingProtocol[];
    decisions: Decision[];
}) {
    return (
        <>
            <Head title="REC Decisions" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto p-4">
                <header className="flex flex-col justify-between gap-3 border-b pb-4 md:flex-row md:items-end">
                    <div className="flex items-center gap-3">
                        <FileCheck2 className="size-6" />
                        <div>
                            <h1 className="text-2xl font-semibold">REC Decisions</h1>
                            <p className="text-sm text-muted-foreground">{decisions.length} issued decision records</p>
                        </div>
                    </div>
                    <Button variant="outline" size="sm" asChild>
                        <Link href={chairDashboard()}>Overview</Link>
                    </Button>
                </header>

                <section className="grid gap-3 sm:grid-cols-2 xl:grid-cols-6">
                    {summary.map((item) => (
                        <div key={item.key} className="rounded-lg border p-4">
                            <div className="text-sm text-muted-foreground">{item.label}</div>
                            <div className="mt-2 text-2xl font-semibold tabular-nums">{item.count}</div>
                        </div>
                    ))}
                </section>

                <section className="overflow-hidden rounded-lg border">
                    <div className="border-b px-4 py-3">
                        <h2 className="font-semibold">Pending Chair Decision</h2>
                    </div>
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th className="px-4 py-3 font-medium">Protocol</th>
                                <th className="px-4 py-3 font-medium">PI</th>
                                <th className="px-4 py-3 font-medium">Status</th>
                                <th className="px-4 py-3 font-medium">Reviews</th>
                                <th className="px-4 py-3 font-medium" />
                            </tr>
                        </thead>
                        <tbody>
                            {pendingProtocols.length > 0 ? pendingProtocols.map((protocol) => (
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
                                    <td className="px-4 py-3">{protocol.assignmentCount}</td>
                                    <td className="px-4 py-3 text-right">
                                        <Button variant="outline" size="sm" asChild>
                                            <Link href={chairShow.url(protocol.id)}>Open</Link>
                                        </Button>
                                    </td>
                                </tr>
                            )) : (
                                <tr className="border-t">
                                    <td className="px-4 py-8 text-center text-muted-foreground" colSpan={5}>
                                        No protocols are waiting for a chair decision.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </section>

                <section className="overflow-hidden rounded-lg border">
                    <div className="border-b px-4 py-3">
                        <h2 className="font-semibold">Decision History</h2>
                    </div>
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th className="px-4 py-3 font-medium">Protocol</th>
                                <th className="px-4 py-3 font-medium">PI</th>
                                <th className="px-4 py-3 font-medium">Result</th>
                                <th className="px-4 py-3 font-medium">Date</th>
                                <th className="px-4 py-3 font-medium" />
                            </tr>
                        </thead>
                        <tbody>
                            {decisions.length > 0 ? decisions.map((decision) => (
                                <tr key={decision.id} className="border-t">
                                    <td className="px-4 py-3">
                                        <div className="font-medium">{decision.title}</div>
                                        <div className="text-muted-foreground">{decision.protocolCode || 'No REC code'} / {decision.reviewRouteLabel}</div>
                                    </td>
                                    <td className="px-4 py-3">{decision.submitterName || 'None'}</td>
                                    <td className="px-4 py-3">
                                        <Badge variant={decision.result === 'approved' ? 'secondary' : 'outline'}>{decision.resultLabel}</Badge>
                                    </td>
                                    <td className="px-4 py-3">{decision.decisionDate || 'No date'}</td>
                                    <td className="px-4 py-3 text-right">
                                        <Button variant="outline" size="sm" asChild>
                                            <Link href={chairShow.url(decision.protocolId)}>Open</Link>
                                        </Button>
                                    </td>
                                </tr>
                            )) : (
                                <tr className="border-t">
                                    <td className="px-4 py-8 text-center text-muted-foreground" colSpan={5}>
                                        No decision records are issued yet.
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

ChairDecisions.layout = {
    breadcrumbs: [
        {
            title: 'REC Chair',
            href: chairDashboard(),
        },
        {
            title: 'Decisions',
            href: chairDecisions(),
        },
    ],
};
