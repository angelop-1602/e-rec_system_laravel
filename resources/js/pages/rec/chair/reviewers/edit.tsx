import { Form, Head, Link } from '@inertiajs/react';
import { index as chairDashboard } from '@/actions/App/Http/Controllers/Rec/ChairDashboardController';
import { index as chairReviewers, update } from '@/actions/App/Http/Controllers/Rec/ChairReviewerController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Reviewer = {
    id: number;
    name: string;
    email: string;
    assignmentCount: number;
};

export default function EditReviewer({ reviewer }: { reviewer: Reviewer }) {
    return (
        <>
            <Head title={`Edit ${reviewer.name}`} />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <header className="flex flex-col justify-between gap-3 border-b pb-4 md:flex-row md:items-end">
                    <div>
                        <h1 className="text-2xl font-semibold">Edit Reviewer</h1>
                        <p className="text-sm text-muted-foreground">{reviewer.assignmentCount} linked review assignments</p>
                    </div>
                    <Button variant="outline" size="sm" asChild>
                        <Link href={chairReviewers()}>Back</Link>
                    </Button>
                </header>

                <section className="max-w-2xl rounded-lg border p-4">
                    <Form {...update.form(reviewer.id)} className="grid gap-4">
                        {({ errors, processing }) => (
                            <>
                                <Field name="name" label="Full Name" defaultValue={reviewer.name} error={errors.name} />
                                <Field name="email" label="Email Address" type="email" defaultValue={reviewer.email} error={errors.email} />
                                <Field name="password" label="New Password" type="password" error={errors.password} />
                                <Field
                                    name="password_confirmation"
                                    label="Confirm New Password"
                                    type="password"
                                    error={errors.password_confirmation}
                                />
                                <div className="flex justify-end gap-2">
                                    <Button variant="outline" type="button" asChild>
                                        <Link href={chairReviewers()}>Cancel</Link>
                                    </Button>
                                    <Button type="submit" disabled={processing}>
                                        {processing ? 'Saving...' : 'Save reviewer'}
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                </section>
            </div>
        </>
    );
}

EditReviewer.layout = {
    breadcrumbs: [
        {
            title: 'REC Chair',
            href: chairDashboard(),
        },
        {
            title: 'Reviewers',
            href: chairReviewers(),
        },
    ],
};

function Field({
    name,
    label,
    type = 'text',
    error,
    defaultValue,
}: {
    name: string;
    label: string;
    type?: string;
    error?: string;
    defaultValue?: string;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={name}>{label}</Label>
            <Input id={name} name={name} type={type} defaultValue={defaultValue} />
            <InputError message={error} />
        </div>
    );
}
