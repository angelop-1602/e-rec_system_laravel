import { Form, Head, Link } from '@inertiajs/react';
import { Plus, Users } from 'lucide-react';
import { useState } from 'react';
import { index as chairDashboard } from '@/actions/App/Http/Controllers/Rec/ChairDashboardController';
import { destroy, edit, index as chairReviewers, store } from '@/actions/App/Http/Controllers/Rec/ChairReviewerController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Reviewer = {
    id: number;
    name: string;
    email: string;
    roles: string[];
    assignmentCount: number;
    createdAt: string | null;
    updatedAt: string | null;
};

export default function ChairReviewers({ reviewers }: { reviewers: Reviewer[] }) {
    const [isCreateOpen, setIsCreateOpen] = useState(false);

    return (
        <>
            <Head title="REC Reviewers" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto p-4">
                <header className="flex flex-col justify-between gap-3 border-b pb-4 md:flex-row md:items-end">
                    <div className="flex items-center gap-3">
                        <Users className="size-6" />
                        <div>
                            <h1 className="text-2xl font-semibold">Reviewers</h1>
                            <p className="text-sm text-muted-foreground">{reviewers.length} reviewer accounts</p>
                        </div>
                    </div>
                    <Dialog open={isCreateOpen} onOpenChange={setIsCreateOpen}>
                        <DialogTrigger asChild>
                            <Button size="sm">
                                <Plus />
                                Add reviewer
                            </Button>
                        </DialogTrigger>
                        <DialogContent>
                            <DialogHeader>
                                <DialogTitle>Add Reviewer</DialogTitle>
                                <DialogDescription>Create a staff login account for a REC reviewer.</DialogDescription>
                            </DialogHeader>
                            <Form
                                {...store.form()}
                                resetOnSuccess
                                onSuccess={() => setIsCreateOpen(false)}
                                className="grid gap-4"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <Field name="name" label="Full Name" error={errors.name} />
                                        <Field name="email" label="Email Address" type="email" error={errors.email} />
                                        <Field name="password" label="Temporary Password" type="password" error={errors.password} />
                                        <Field
                                            name="password_confirmation"
                                            label="Confirm Temporary Password"
                                            type="password"
                                            error={errors.password_confirmation}
                                        />
                                        <DialogFooter>
                                            <DialogClose asChild>
                                                <Button variant="outline" type="button">
                                                    Cancel
                                                </Button>
                                            </DialogClose>
                                            <Button type="submit" disabled={processing}>
                                                {processing ? 'Saving...' : 'Create reviewer'}
                                            </Button>
                                        </DialogFooter>
                                    </>
                                )}
                            </Form>
                        </DialogContent>
                    </Dialog>
                </header>

                <section className="overflow-hidden rounded-lg border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th className="px-4 py-3 font-medium">Reviewer</th>
                                <th className="px-4 py-3 font-medium">Assignments</th>
                                <th className="px-4 py-3 font-medium">Roles</th>
                                <th className="px-4 py-3 font-medium">Updated</th>
                                <th className="px-4 py-3 font-medium" />
                            </tr>
                        </thead>
                        <tbody>
                            {reviewers.length > 0 ? (
                                reviewers.map((reviewer) => (
                                    <tr key={reviewer.id} className="border-t">
                                        <td className="px-4 py-3">
                                            <div className="font-medium">{reviewer.name}</div>
                                            <div className="text-muted-foreground">{reviewer.email}</div>
                                        </td>
                                        <td className="px-4 py-3">{reviewer.assignmentCount}</td>
                                        <td className="px-4 py-3">{reviewer.roles.map(formatToken).join(', ')}</td>
                                        <td className="px-4 py-3">{formatDate(reviewer.updatedAt)}</td>
                                        <td className="px-4 py-3">
                                            <div className="flex justify-end gap-2">
                                                <Button variant="outline" size="sm" asChild>
                                                    <Link href={edit.url(reviewer.id)}>Edit</Link>
                                                </Button>
                                                <Form {...destroy.form(reviewer.id)}>
                                                    {({ processing }) => (
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                                            type="submit"
                                                            disabled={processing || reviewer.assignmentCount > 0}
                                                        >
                                                            Remove
                                                        </Button>
                                                    )}
                                                </Form>
                                            </div>
                                        </td>
                                    </tr>
                                ))
                            ) : (
                                <tr className="border-t">
                                    <td className="px-4 py-8 text-center text-muted-foreground" colSpan={5}>
                                        No reviewer accounts have been added.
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

ChairReviewers.layout = {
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

function formatToken(value: string) {
    return value
        .split('_')
        .filter(Boolean)
        .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
        .join(' ');
}

function Field({
    name,
    label,
    type = 'text',
    error,
}: {
    name: string;
    label: string;
    type?: string;
    error?: string;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={name}>{label}</Label>
            <Input id={name} name={name} type={type} />
            <InputError message={error} />
        </div>
    );
}
