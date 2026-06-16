import { Head, Link } from '@inertiajs/react';
import { Inbox } from 'lucide-react';
import { index as chairDashboard } from '@/actions/App/Http/Controllers/Rec/ChairDashboardController';
import { index as chairIndex, show as chairShow } from '@/actions/App/Http/Controllers/Rec/ChairQueueController';
import { Button } from '@/components/ui/button';

type Protocol = {
    id: number;
    protocolCode: string | null;
    title: string;
    statusLabel: string;
    reviewRouteLabel: string | null;
    submitterName: string | null;
    submitterEmail: string | null;
    submittedAt: string | null;
    assignmentCount: number;
    decisionCount: number;
};

export default function ChairQueue({ protocols }: { protocols: Protocol[] }) {
    return (
        <>
            <Head title="REC Chair Queue" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto p-4">
                <header className="flex flex-col justify-between gap-3 border-b pb-4 md:flex-row md:items-end">
                    <div className="flex items-center gap-3">
                        <Inbox className="size-6" />
                        <div>
                            <h1 className="text-2xl font-semibold">Protocol Queue</h1>
                            <p className="text-sm text-muted-foreground">{protocols.length} active verified submissions</p>
                        </div>
                    </div>
                    <Button variant="outline" size="sm" asChild>
                        <Link href={chairDashboard()}>Overview</Link>
                    </Button>
                </header>
                <div className="overflow-hidden rounded-lg border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th className="px-4 py-3 font-medium">Protocol</th>
                                <th className="px-4 py-3 font-medium">PI</th>
                                <th className="px-4 py-3 font-medium">Status</th>
                                <th className="px-4 py-3 font-medium">Route</th>
                                <th className="px-4 py-3 font-medium" />
                            </tr>
                        </thead>
                        <tbody>
                            {protocols.length > 0 ? protocols.map((protocol) => (
                                <tr key={protocol.id} className="border-t">
                                    <td className="px-4 py-3">
                                        <div className="font-medium">{protocol.title}</div>
                                        <div className="text-muted-foreground">{protocol.protocolCode}</div>
                                    </td>
                                    <td className="px-4 py-3">
                                        <div>{protocol.submitterName}</div>
                                        <div className="text-muted-foreground">{protocol.submitterEmail}</div>
                                    </td>
                                    <td className="px-4 py-3">{protocol.statusLabel}</td>
                                    <td className="px-4 py-3">{protocol.reviewRouteLabel || 'Unrouted'}</td>
                                    <td className="px-4 py-3 text-right">
                                        <Button variant="outline" size="sm" asChild>
                                            <Link href={chairShow.url(protocol.id)}>Open</Link>
                                        </Button>
                                    </td>
                                </tr>
                            )) : (
                                <tr className="border-t">
                                    <td className="px-4 py-8 text-center text-muted-foreground" colSpan={5}>
                                        No verified protocols are waiting in the chair queue.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}

ChairQueue.layout = {
    breadcrumbs: [
        {
            title: 'REC Chair',
            href: chairDashboard(),
        },
        {
            title: 'Protocol Queue',
            href: chairIndex(),
        },
    ],
};
