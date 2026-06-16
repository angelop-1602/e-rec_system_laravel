import { Head, Link } from '@inertiajs/react';
import { MailCheck, Search } from 'lucide-react';
import { create as trackingCreate } from '@/actions/App/Http/Controllers/Rec/PublicTrackingController';
import { Button } from '@/components/ui/button';

type Protocol = {
    id: number;
    title: string;
    statusLabel: string;
};

export default function PendingSubmission({ protocol }: { protocol: Protocol }) {
    return (
        <>
            <Head title="Verify REC Submission" />
            <main className="grid min-h-screen place-items-center bg-background px-4 text-foreground">
                <section className="grid w-full max-w-2xl gap-6 rounded-md border p-6">
                    <div className="flex items-center gap-3">
                        <MailCheck className="size-8" />
                        <div>
                            <p className="text-sm text-muted-foreground">{protocol.statusLabel}</p>
                            <h1 className="text-2xl font-semibold">{protocol.title}</h1>
                        </div>
                    </div>
                    <p className="text-sm text-muted-foreground">
                        The PI email verification link has been sent. Chair review starts after verification.
                    </p>
                    <Button variant="outline" asChild className="w-fit">
                        <Link href={trackingCreate.url()}>
                            <Search />
                            Track a verified submission
                        </Link>
                    </Button>
                </section>
            </main>
        </>
    );
}
