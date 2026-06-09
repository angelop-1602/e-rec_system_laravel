import { Head, Link } from '@inertiajs/react';
import { Inbox } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { index as chairIndex, show as chairShow } from '@/actions/App/Http/Controllers/Rec/ChairQueueController';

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
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <div className="flex flex-col justify-between gap-3 rounded-xl border border-sidebar-border/70 p-4 md:flex-row md:items-center dark:border-sidebar-border">
                    <div className="flex items-center gap-3">
                    <Inbox className="size-6" />
                    <div>
                        <h1 className="text-2xl font-semibold">REC Chair Queue</h1>
                        <p className="text-sm text-muted-foreground">{protocols.length} verified submissions</p>
                    </div>
                    </div>
                </div>
                <div className="overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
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
            title: 'Chair Workspace',
            href: chairIndex(),
        },
    ],
};
