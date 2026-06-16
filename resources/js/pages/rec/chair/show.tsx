import { Head, Link } from '@inertiajs/react';

import { index as chairDashboard } from '@/actions/App/Http/Controllers/Rec/ChairDashboardController';
import { index as chairIndex } from '@/actions/App/Http/Controllers/Rec/ChairQueueController';
import InitialSubmissionCheckCard from '@/components/rec/initial-submission-check-card';
import type { InitialDocumentCheck } from '@/components/rec/initial-submission-check-card';
import ProtocolDocumentsCard from '@/components/rec/protocol-documents-card';
import ProtocolInformationCard from '@/components/rec/protocol-information-card';
import { Button } from '@/components/ui/button';

type Protocol = {
    currentApprovedVersionNumber: number | null;
    currentReviewCycleNumber: number | null;
    currentVersionNumber: number | null;
    id: number;
    initialDocumentCheck: InitialDocumentCheck;
    payload: Record<string, unknown>;
    protocolCode: string | null;
    reviewRouteLabel: string | null;
    statusLabel: string;
    submitter: {
        contactNumber: string;
        department: string | null;
        email: string;
        institution: string | null;
        name: string;
    };
    title: string;
};

export default function ChairProtocolShow({
    protocol,
}: {
    protocol: Protocol;
}) {
    return (
        <>
            <Head title={protocol.title} />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <div className="flex flex-col justify-between gap-3 rounded-xl border border-sidebar-border/70 p-4 sm:flex-row sm:items-start dark:border-sidebar-border">
                    <div>
                        <p className="text-sm text-muted-foreground">
                            {protocol.protocolCode}
                        </p>
                        <h1 className="text-2xl font-semibold">
                            {protocol.title}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {protocol.statusLabel} /{' '}
                            {protocol.reviewRouteLabel || 'Unrouted'}
                        </p>
                    </div>
                    <Button variant="outline" asChild>
                        <Link href={chairIndex.url()}>Back</Link>
                    </Button>
                </div>

                <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_34rem] xl:items-start 2xl:grid-cols-[minmax(0,1fr)_38rem]">
                    <ProtocolInformationCard
                        currentApprovedVersionNumber={
                            protocol.currentApprovedVersionNumber
                        }
                        currentReviewCycleNumber={
                            protocol.currentReviewCycleNumber
                        }
                        currentVersionNumber={protocol.currentVersionNumber}
                        payload={protocol.payload}
                        protocolCode={protocol.protocolCode}
                        reviewRouteLabel={protocol.reviewRouteLabel}
                        statusLabel={protocol.statusLabel}
                        submitter={protocol.submitter}
                        title={protocol.title}
                    />
                    <ProtocolDocumentsCard
                        items={protocol.initialDocumentCheck.items}
                        processTitle={protocol.initialDocumentCheck.title}
                    />
                </div>

                <InitialSubmissionCheckCard
                    check={protocol.initialDocumentCheck}
                    protocolId={protocol.id}
                />
            </div>
        </>
    );
}

ChairProtocolShow.layout = {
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
