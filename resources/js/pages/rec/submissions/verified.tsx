import { Head, Link } from '@inertiajs/react';
import { ClipboardCheck, Search } from 'lucide-react';
import { Button } from '@/components/ui/button';

type Protocol = {
    protocolCode: string | null;
    title: string;
    statusLabel: string;
};

type Tracking = {
    code: string | null;
    pin: string | null;
    url: string | null;
};

export default function VerifiedSubmission({ protocol, tracking }: { protocol: Protocol; tracking: Tracking }) {
    return (
        <>
            <Head title="REC Submission Verified" />
            <main className="grid min-h-screen place-items-center bg-background px-4 text-foreground">
                <section className="grid w-full max-w-2xl gap-6 rounded-md border p-6">
                    <div className="flex items-center gap-3">
                        <ClipboardCheck className="size-8" />
                        <div>
                            <p className="text-sm text-muted-foreground">{protocol.statusLabel}</p>
                            <h1 className="text-2xl font-semibold">{protocol.title}</h1>
                        </div>
                    </div>
                    <dl className="grid gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt className="text-muted-foreground">Protocol code</dt>
                            <dd className="font-medium">{protocol.protocolCode}</dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground">Tracking code</dt>
                            <dd className="font-medium">{tracking.code}</dd>
                        </div>
                        {tracking.pin && (
                            <div>
                                <dt className="text-muted-foreground">PIN</dt>
                                <dd className="font-medium">{tracking.pin}</dd>
                            </div>
                        )}
                    </dl>
                    {tracking.url && (
                        <Button asChild className="w-fit">
                            <Link href={tracking.url}>
                                <Search />
                                Open tracking portal
                            </Link>
                        </Button>
                    )}
                </section>
            </main>
        </>
    );
}
