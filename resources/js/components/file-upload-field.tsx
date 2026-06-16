import { FileText, UploadCloud } from 'lucide-react';
import { useId, useState } from 'react';
import type { ChangeEvent, ComponentPropsWithoutRef } from 'react';

import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

type FileUploadFieldProps = Omit<ComponentPropsWithoutRef<'input'>, 'className' | 'required' | 'type'> & {
    className?: string;
    error?: string;
    helperText?: string;
    label: string;
    required?: boolean;
};

export default function FileUploadField({
    accept,
    className,
    disabled,
    error,
    helperText = 'Accepted formats: PDF, JPG, JPEG, PNG, GIF, WEBP.',
    id,
    label,
    multiple,
    name,
    onChange,
    required = false,
    ...props
}: FileUploadFieldProps) {
    const generatedId = useId();
    const inputId = id ?? generatedId;
    const descriptionId = `${inputId}-description`;
    const errorId = `${inputId}-error`;
    const [selectedFileNames, setSelectedFileNames] = useState<string[]>([]);
    const hasError = Boolean(error);
    const hasSelectedFiles = selectedFileNames.length > 0;
    const selectedFileSummary =
        selectedFileNames.length === 1 ? selectedFileNames[0] : `${selectedFileNames.length} files selected`;

    function handleChange(event: ChangeEvent<HTMLInputElement>): void {
        setSelectedFileNames(Array.from(event.currentTarget.files ?? []).map((file) => file.name));
        onChange?.(event);
    }

    return (
        <div className={cn('grid gap-2', className)}>
            <input
                {...props}
                id={inputId}
                name={name}
                type="file"
                accept={accept}
                disabled={disabled}
                multiple={multiple}
                aria-describedby={`${descriptionId}${hasError ? ` ${errorId}` : ''}`}
                aria-invalid={hasError}
                aria-required={required}
                className="peer sr-only"
                onChange={handleChange}
            />
            <Label
                htmlFor={inputId}
                className={cn(
                    'flex cursor-pointer items-center gap-4 rounded-md border border-dashed bg-background p-4 leading-normal shadow-xs transition-[background-color,border-color,box-shadow]',
                    'hover:border-primary/60 hover:bg-accent/40 peer-focus-visible:border-ring peer-focus-visible:ring-3 peer-focus-visible:ring-ring/50',
                    hasError && 'border-destructive text-destructive hover:border-destructive',
                    disabled && 'pointer-events-none opacity-50',
                )}
            >
                <span
                    className={cn(
                        'flex size-11 shrink-0 items-center justify-center rounded-md border bg-muted text-muted-foreground',
                        hasSelectedFiles && 'border-primary/20 bg-primary/10 text-primary',
                    )}
                >
                    {hasSelectedFiles ? <FileText className="size-5" /> : <UploadCloud className="size-5" />}
                </span>

                <span className="min-w-0 flex-1 space-y-1">
                    <span className="block text-sm font-medium">
                        {label}
                        {required ? <span className="text-destructive"> *</span> : null}
                    </span>
                    <span
                        id={descriptionId}
                        className={cn('block truncate text-sm', hasSelectedFiles ? 'text-foreground' : 'text-muted-foreground')}
                    >
                        {hasSelectedFiles ? selectedFileSummary : helperText}
                    </span>
                </span>

                <span className="hidden shrink-0 rounded-md border px-3 py-1.5 text-sm font-medium text-foreground sm:inline-flex">
                    {hasSelectedFiles ? 'Change file' : 'Choose file'}
                </span>
            </Label>
            <InputError id={errorId} message={error} />
        </div>
    );
}
