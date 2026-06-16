import { Head, Link } from '@inertiajs/react';
import { Archive } from 'lucide-react';
import { index as chairArchive } from '@/actions/App/Http/Controllers/Rec/ChairArchiveController';
import { index as chairDashboard } from '@/actions/App/Http/Controllers/Rec/ChairDashboardController';
import { show as chairShow } from '@/actions/App/Http/Controllers/Rec/ChairQueueController';
import { Button } from '@/components/ui/button';

type ArchivedProtocol = {
    id: number;
    protocolCode: string | null;
    title: string;
    submitterName: string | null;
    reviewRouteLabel: string | null;
    approvedVersionNumber: number | null;
    submissionCount: number;
    archivedAt: string | null;
};

export default function ChairArchive({ protocols }: { protocols: ArchivedProtocol[] }) {
    return (
        <>
            <Head title="REC Archive" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto p-4">
                <header className="flex flex-col justify-between gap-3 border-b pb-4 md:flex-row md:items-end">
                    <div className="flex items-center gap-3">
                        <Archive className="size-6" />
                        <div>
                            <h1 className="text-2xl font-semibold">REC Archive</h1>
                            <p className="text-sm text-muted-foreground">{protocols.length} closed protocol records</p>
                        </div>
                    </div>
                    <Button variant="outline" size="sm" asChild>
                        <Link href={chairDashboard()}>Overview</Link>
                    </Button>
                </header>

                <section className="overflow-hidden rounded-lg border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th className="px-4 py-3 font-medium">Protocol</th>
                                <th className="px-4 py-3 font-medium">PI</th>
                                <th className="px-4 py-3 font-medium">Route</th>
                                <th className="px-4 py-3 font-medium">Approved Version</th>
                                <th className="px-4 py-3 font-medium">Archived</th>
                                <th className="px-4 py-3 font-medium" />
                            </tr>
                        </thead>
                        <tbody>
                            {protocols.length > 0 ? protocols.map((protocol) => (
                                <tr key={protocol.id} className="border-t">
                                    <td className="px-4 py-3">
                                        <div className="font-medium">{protocol.title}</div>
                                        <div className="text-muted-foreground">{protocol.protocolCode || 'No REC code'} / {protocol.submissionCount} submissions</div>
                                    </td>
                                    <td className="px-4 py-3">{protocol.submitterName || 'None'}</td>
                                    <td className="px-4 py-3">{protocol.reviewRouteLabel || 'Unrouted'}</td>
                                    <td className="px-4 py-3">{protocol.approvedVersionNumber ? `V${protocol.approvedVersionNumber}` : 'None'}</td>
                                    <td className="px-4 py-3">{formatDate(protocol.archivedAt)}</td>
                                    <td className="px-4 py-3 text-right">
                                        <Button variant="outline" size="sm" asChild>
                                            <Link href={chairShow.url(protocol.id)}>Open</Link>
                                        </Button>
                                    </td>
                                </tr>
                            )) : (
                                <tr className="border-t">
                                    <td className="px-4 py-8 text-center text-muted-foreground" colSpan={6}>
                                        No archived protocols yet.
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

ChairArchive.layout = {
    breadcrumbs: [
        {
            title: 'REC Chair',
            href: chairDashboard(),
        },
        {
            title: 'Archive',
            href: chairArchive(),
        },
    ],
};

function formatDate(value: string | null) {
    if (!value) {
        return 'No date';
    }

    return new Intl.DateTimeFormat(undefined, {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    }).format(new Date(value));
}
