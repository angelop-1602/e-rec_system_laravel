import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft, Search } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { authenticate } from '@/actions/App/Http/Controllers/Rec/PublicTrackingController';
import { create as submitCreate } from '@/actions/App/Http/Controllers/Rec/PublicSubmissionController';

export default function TrackingLogin() {
    return (
        <>
            <Head title="Track REC Submission" />
            <main className="grid min-h-screen place-items-center bg-background px-4 text-foreground">
                <section className="grid w-full max-w-md gap-6 rounded-md border p-6">
                    <div>
                        <p className="text-sm text-muted-foreground">SPUP REC</p>
                        <h1 className="text-2xl font-semibold">Track Submission</h1>
                    </div>
                    <Form {...authenticate.form()} className="grid gap-4">
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="tracking_code">Tracking code</Label>
                                    <Input id="tracking_code" name="tracking_code" />
                                    <InputError message={errors.tracking_code} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="pin">PIN</Label>
                                    <Input id="pin" name="pin" inputMode="numeric" maxLength={6} />
                                    <InputError message={errors.pin} />
                                </div>
                                <Button type="submit" disabled={processing}>
                                    <Search />
                                    {processing ? 'Checking' : 'Open'}
                                </Button>
                            </>
                        )}
                    </Form>
                    <Button variant="ghost" asChild className="w-fit">
                        <Link href={submitCreate.url()}>
                            <ArrowLeft />
                            Submit protocol
                        </Link>
                    </Button>
                </section>
            </main>
        </>
    );
}
