import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, CheckCircle2, ClipboardList, FilePlus2, LockKeyhole, MailCheck, Search } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { dashboard, login } from '@/routes';
import { create as submissionCreate } from '@/routes/rec/submissions';
import { create as trackingCreate } from '@/routes/rec/tracking';

const steps = [
    {
        title: 'Prepare',
        description: 'Gather the protocol file, REC forms, consent documents, CV, and payment proof.',
        icon: ClipboardList,
    },
    {
        title: 'Verify',
        description: 'Use the link sent to the PI email address before the REC chair receives the submission.',
        icon: MailCheck,
    },
    {
        title: 'Track',
        description: 'Use the issued tracking code and PIN for status checks, corrections, and resubmissions.',
        icon: Search,
    },
];

const checks = ['Private document storage', 'Email verification before chair review', 'Tracking code and PIN access'];

export default function Welcome() {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="SPUP REC Proponent Portal" />
            <main className="min-h-screen bg-[#fbfaf7] text-[#20251f] dark:bg-[#0c100d] dark:text-[#f4f1e8]">
                <header className="mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-6 py-5">
                    <Link href="/" className="flex items-center gap-3">
                        <img src="/apple-touch-icon.png" alt="" className="size-10 rounded-md border border-[#d8c9a5] bg-white p-1 dark:border-[#51452f] dark:bg-[#171c16]" />
                        <div className="leading-tight">
                            <div className="text-sm font-semibold">SPUP REC</div>
                            <div className="text-xs text-[#667064] dark:text-[#aeb9a9]">Proponent Portal</div>
                        </div>
                    </Link>
                    <nav className="flex items-center gap-2 text-sm">
                        <Button variant="ghost" asChild>
                            <Link href={trackingCreate.url()}>
                                <Search />
                                Track
                            </Link>
                        </Button>
                        <Button variant="outline" asChild>
                            <Link href={auth.user ? dashboard() : login()}>
                                <LockKeyhole />
                                {auth.user ? 'Workspace' : 'Staff'}
                            </Link>
                        </Button>
                    </nav>
                </header>

                <section className="mx-auto flex min-h-[60vh] w-full max-w-4xl flex-col items-center justify-center gap-7 px-6 py-12 text-center">
                    <img src="/apple-touch-icon.png" alt="" className="size-20 rounded-md border border-[#d8c9a5] bg-white p-2 shadow-sm dark:border-[#51452f] dark:bg-[#171c16]" />
                    <div className="grid gap-4">
                        <p className="text-sm font-medium uppercase text-[#6b5d2f] dark:text-[#d8c982]">Research Ethics Committee</p>
                        <h1 className="text-4xl font-semibold text-balance sm:text-5xl">SPUP REC Proponent Portal</h1>
                        <p className="mx-auto max-w-2xl text-base leading-7 text-[#5e675d] dark:text-[#bac4b6]">
                            Submit a protocol, verify the PI email address, and return with a tracking code and PIN when the REC requests action.
                        </p>
                    </div>
                    <div className="flex flex-col justify-center gap-3 sm:flex-row">
                        <Button size="lg" asChild>
                            <Link href={submissionCreate.url()}>
                                <FilePlus2 />
                                Start submission
                                <ArrowRight />
                            </Link>
                        </Button>
                        <Button size="lg" variant="outline" asChild>
                            <Link href={trackingCreate.url()}>
                                <Search />
                                Track existing record
                            </Link>
                        </Button>
                    </div>
                </section>

                <section className="border-y border-[#e5dcc9] bg-white/75 px-6 py-8 dark:border-[#2f382d] dark:bg-[#121711]">
                    <div className="mx-auto grid max-w-6xl gap-4 md:grid-cols-3">
                        {steps.map((step) => (
                            <article key={step.title} className="grid gap-3 rounded-md border border-[#e0d5bd] bg-[#fffdf9] p-5 dark:border-[#35402f] dark:bg-[#171c16]">
                                <step.icon className="size-5 text-[#806a22] dark:text-[#e0ca6a]" />
                                <div className="grid gap-1">
                                    <h2 className="text-base font-semibold">{step.title}</h2>
                                    <p className="text-sm leading-6 text-[#657063] dark:text-[#b8c2b3]">{step.description}</p>
                                </div>
                            </article>
                        ))}
                    </div>
                </section>

                <section className="mx-auto grid max-w-6xl gap-6 px-6 py-10 lg:grid-cols-[1fr_1.2fr]">
                    <div>
                        <p className="text-sm font-medium uppercase text-[#6b5d2f] dark:text-[#d8c982]">Before You Submit</p>
                        <h2 className="mt-2 text-2xl font-semibold">Keep the PI email address accessible.</h2>
                    </div>
                    <div className="grid gap-3">
                        {checks.map((check) => (
                            <div key={check} className="flex items-center gap-3 rounded-md border border-[#e0d5bd] bg-white px-4 py-3 text-sm dark:border-[#35402f] dark:bg-[#171c16]">
                                <CheckCircle2 className="size-4 text-[#2f7d54] dark:text-[#79d99e]" />
                                <span>{check}</span>
                            </div>
                        ))}
                    </div>
                </section>
            </main>
        </>
    );
}
