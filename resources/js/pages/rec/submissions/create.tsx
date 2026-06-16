import { Form, Head, Link } from '@inertiajs/react';
import { ClipboardCheck, FileText, Plus, Search, Send, Upload, X } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { store as storeSubmission } from '@/actions/App/Http/Controllers/Rec/PublicSubmissionController';
import { create as trackingCreate } from '@/actions/App/Http/Controllers/Rec/PublicTrackingController';
import FileUploadField from '@/components/file-upload-field';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type FormErrors = Partial<Record<string, string>>;
type StepKey = 'details' | 'documents' | 'review';
type DynamicRow = {
    id: string;
};
type DocumentSlot = {
    group: 'basic' | 'supplementary';
    key: string;
    label: string;
    required?: boolean;
};

const steps: { key: StepKey; label: string }[] = [
    { key: 'details', label: 'Protocol Information' },
    { key: 'documents', label: 'Protocol Documents' },
    { key: 'review', label: 'Review' },
];

const documentSlots: DocumentSlot[] = [
    { group: 'basic', key: 'endorsementLetter', label: "Endorsement Letter / Adviser's Certification", required: true },
    { group: 'basic', key: 'researchProposal', label: 'Research Proposal / Study Protocol', required: true },
    { group: 'basic', key: 'abstract', label: 'Abstract' },
    { group: 'basic', key: 'technicalReviewApproval', label: 'Technical Review Approval' },
    { group: 'basic', key: 'proposalDefenseMinutes', label: 'Minutes of Proposal Defense' },
    { group: 'basic', key: 'curriculumVitae', label: 'Curriculum Vitae of Researcher/s', required: true },
    { group: 'basic', key: 'proofOfPayment', label: 'Proof of Payment of Ethics Review Fee' },
    { group: 'supplementary', key: 'questionnaire', label: 'Questionnaire' },
    { group: 'supplementary', key: 'dataCollectionForms', label: 'Data Collection Forms' },
    { group: 'supplementary', key: 'productBrochure', label: 'Product Brochure' },
    { group: 'supplementary', key: 'philippineFdaAuthorization', label: 'Philippine FDA Marketing Authorization or Import License' },
    { group: 'supplementary', key: 'permitForSpecialPopulation', label: 'Permit for Special Population' },
    { group: 'supplementary', key: 'otherSupportingDocument', label: 'Other Supporting Document' },
];

const basicDocumentSlots = documentSlots.filter((slot) => slot.group === 'basic');
const supplementaryDocumentSlots = documentSlots.filter((slot) => slot.group === 'supplementary');
const acceptedFileTypes = '.pdf,.jpg,.jpeg,.png,.gif,.webp';
const documentRowClass = 'relative grid gap-4 rounded-md border p-4';
const removableDocumentRowClass = `${documentRowClass} pr-14`;
const monthOptions = [
    ['01', 'January'],
    ['02', 'February'],
    ['03', 'March'],
    ['04', 'April'],
    ['05', 'May'],
    ['06', 'June'],
    ['07', 'July'],
    ['08', 'August'],
    ['09', 'September'],
    ['10', 'October'],
    ['11', 'November'],
    ['12', 'December'],
] as const;

function createRow(prefix: string): DynamicRow {
    return {
        id: `${prefix}-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`,
    };
}

export default function CreatePublicSubmission() {
    const currentYear = new Date().getFullYear();
    const [currentStep, setCurrentStep] = useState<StepKey>('details');
    const [coResearchers, setCoResearchers] = useState<DynamicRow[]>([{ id: 'co-researcher-1' }]);
    const [additionalConsentForms, setAdditionalConsentForms] = useState<DynamicRow[]>([]);
    const [assentForms, setAssentForms] = useState<DynamicRow[]>([]);
    const [parentGuardianConsentForms, setParentGuardianConsentForms] = useState<DynamicRow[]>([]);
    const [customSupportingDocuments, setCustomSupportingDocuments] = useState<DynamicRow[]>([]);
    const [doesNotInvolveHumanParticipants, setDoesNotInvolveHumanParticipants] = useState(false);
    const [natureOfStudy, setNatureOfStudy] = useState('');
    const [typeOfStudy, setTypeOfStudy] = useState('');
    const [studySite, setStudySite] = useState('');
    const [fundingSource, setFundingSource] = useState('');
    const [nonHumanStudyKind, setNonHumanStudyKind] = useState('');
    const [hasOtherRecSubmission, setHasOtherRecSubmission] = useState('');
    const [startMonth, setStartMonth] = useState('');
    const [startYear, setStartYear] = useState('');
    const [endMonth, setEndMonth] = useState('');
    const [endYear, setEndYear] = useState('');
    const yearOptions = Array.from({ length: 13 }, (_, index) => String(currentYear - 2 + index));
    const currentStepIndex = steps.findIndex((step) => step.key === currentStep);
    const computedStudyType = doesNotInvolveHumanParticipants
        ? (nonHumanStudyKind === 'animal' ? 'animal' : 'non_human')
        : 'human';

    return (
        <>
            <Head title="REC Submission" />
            <main className="min-h-screen bg-background text-foreground">
                <header className="border-b">
                    <div className="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4">
                        <div>
                            <p className="text-sm font-medium text-muted-foreground">SPUP REC</p>
                            <h1 className="text-2xl font-semibold">Protocol Submission</h1>
                        </div>
                        <Button variant="outline" asChild>
                            <Link href={trackingCreate.url()}>
                                <Search />
                                Track
                            </Link>
                        </Button>
                    </div>
                </header>

                <Form {...storeSubmission.form()} encType="multipart/form-data" className="mx-auto grid max-w-6xl gap-6 px-4 py-6">
                    {({ errors, processing, progress }) => {
                        const formErrors = errors as FormErrors;

                        return (
                            <>
                                <nav className="grid gap-2 rounded-md border p-2 sm:grid-cols-3">
                                    {steps.map((step, index) => (
                                        <button
                                            key={step.key}
                                            type="button"
                                            className={`rounded-md px-3 py-2 text-left text-sm font-medium ${
                                                currentStep === step.key ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-muted'
                                            }`}
                                            onClick={() => setCurrentStep(step.key)}
                                        >
                                            <span className="mr-2">{index + 1}.</span>
                                            {step.label}
                                        </button>
                                    ))}
                                </nav>

                                <input type="hidden" name="study_type" value={computedStudyType} />
                                <input type="hidden" name="uses_informed_consent" value={doesNotInvolveHumanParticipants ? '0' : '1'} />

                                <section className={currentStep === 'details' ? 'grid gap-6' : 'hidden'}>
                                    <Panel icon={<ClipboardCheck className="size-5" />} title="General Information">
                                        <div className="grid gap-4 md:grid-cols-2">
                                            <Field label="Protocol Title" name="title" error={formErrors.title} className="md:col-span-2" />
                                            <Field label="Principal Investigator Name" name="pi_name" error={formErrors.pi_name} />
                                            <Field label="Principal Investigator Position" name="pi_position" error={formErrors.pi_position} />
                                            <Field label="Principal Investigator Institution" name="pi_institution" error={formErrors.pi_institution} />
                                            <Field label="Principal Investigator Department" name="pi_department" error={formErrors.pi_department} />
                                            <Textarea label="Principal Investigator Address" name="pi_address" error={formErrors.pi_address} className="md:col-span-2" />
                                            <Field label="Principal Investigator Contact Number" name="pi_contact_number" error={formErrors.pi_contact_number} />
                                            <Field label="Principal Investigator Email Address" name="pi_email" type="email" error={formErrors.pi_email} />
                                        </div>
                                    </Panel>

                                    <Panel title="Co-researchers">
                                        <DynamicRows
                                            rows={coResearchers}
                                            title=""
                                            addLabel="Add co-researcher"
                                            onAdd={() => setCoResearchers((rows) => [...rows, createRow('co-researcher')])}
                                        >
                                            {coResearchers.map((row, index) => (
                                                <div key={row.id} className="grid gap-4 rounded-md border p-4 md:grid-cols-[minmax(0,1fr)_auto]">
                                                    <Field label={`Co-researcher ${index + 1} Full Name`} name={`co_researchers[${index}][name]`} error={formErrors[`co_researchers.${index}.name`]} />
                                                    <RemoveRowButton
                                                        disabled={coResearchers.length === 1}
                                                        onClick={() => setCoResearchers((rows) => rows.filter((item) => item.id !== row.id))}
                                                    />
                                                </div>
                                            ))}
                                        </DynamicRows>
                                    </Panel>

                                    <div className="grid gap-6 lg:grid-cols-2">
                                        <Panel title="Adviser">
                                            <Field label="Adviser Name" name="advisers[0][name]" error={formErrors['advisers.0.name'] ?? formErrors.adviser_name} />
                                        </Panel>

                                        <Panel title="Nature of Study">
                                            <SelectField
                                                label="Nature of Study"
                                                name="nature_of_study"
                                                error={formErrors.nature_of_study}
                                                value={natureOfStudy}
                                                onChange={setNatureOfStudy}
                                                options={[
                                                    ['undergraduate_thesis', 'Undergraduate Thesis'],
                                                    ['masters_thesis', "Master's Thesis"],
                                                    ['doctoral_dissertation', 'Doctoral Dissertation'],
                                                    ['faculty_staff_research', 'Faculty/Staff Research'],
                                                    ['funded_research', 'Funded Research'],
                                                    ['others', 'Others'],
                                                ]}
                                            />
                                            {natureOfStudy === 'others' ? <Field label="Nature of Study Other Text" name="nature_of_study_other" error={formErrors.nature_of_study_other} /> : null}
                                        </Panel>
                                    </div>

                                    <div className="grid gap-6 lg:grid-cols-2">
                                        <Panel title="Type of Study">
                                            <SelectField
                                                label="Type of Study"
                                                name="type_of_study"
                                                error={formErrors.type_of_study}
                                                value={typeOfStudy}
                                                onChange={setTypeOfStudy}
                                                options={[
                                                    ['social_behavioral', 'Social/Behavioral'],
                                                    ['public_health_research', 'Public Health Research'],
                                                    ['health_operations', 'Health Operations'],
                                                    ['biomedical_studies', 'Biomedical Studies'],
                                                    ['clinical_trials', 'Clinical Trials'],
                                                    ['others', 'Others'],
                                                ]}
                                            />
                                            {typeOfStudy === 'others' ? <Field label="Type of Study Other Text" name="type_of_study_other" error={formErrors.type_of_study_other} /> : null}
                                        </Panel>

                                        <Panel title="Study Site">
                                            <SelectField
                                                label="Study Site"
                                                name="study_site"
                                                error={formErrors.study_site}
                                                value={studySite}
                                                onChange={setStudySite}
                                                options={[
                                                    ['within_university', 'Research within the University'],
                                                    ['outside_university', 'Research outside the University'],
                                                ]}
                                            />
                                            {studySite === 'outside_university' ? <Field label="Study Site Details" name="study_site_details" error={formErrors.study_site_details} /> : null}
                                        </Panel>
                                    </div>

                                    <div className="grid gap-6 lg:grid-cols-2">
                                        <Panel title="Source of Funding">
                                            <SelectField
                                                label="Source of Funding"
                                                name="funding_source"
                                                error={formErrors.funding_source}
                                                value={fundingSource}
                                                onChange={setFundingSource}
                                                options={[
                                                    ['self_funded', 'Self-Funded'],
                                                    ['institution_funded', 'Institution-Funded'],
                                                    ['government_funded', 'Government-Funded'],
                                                    ['pharmaceutical_company', 'Pharmaceutical Company'],
                                                    ['scholarship', 'Scholarship'],
                                                    ['research_grant', 'Research Grant'],
                                                    ['others', 'Others'],
                                                ]}
                                            />
                                            {fundingSource === 'others' ? <Field label="Funding Source Other Text" name="funding_source_other" error={formErrors.funding_source_other} /> : null}
                                        </Panel>

                                        <Panel title="Duration of Study">
                                            <div className="grid gap-4 md:grid-cols-2">
                                                <MonthYearField
                                                    label="Expected Data Collection Start"
                                                    name="start_date"
                                                    month={startMonth}
                                                    year={startYear}
                                                    years={yearOptions}
                                                    error={formErrors.start_date}
                                                    onMonthChange={setStartMonth}
                                                    onYearChange={setStartYear}
                                                />
                                                <MonthYearField
                                                    label="Expected Study Completion"
                                                    name="end_date"
                                                    month={endMonth}
                                                    year={endYear}
                                                    years={yearOptions}
                                                    error={formErrors.end_date}
                                                    onMonthChange={setEndMonth}
                                                    onYearChange={setEndYear}
                                                />
                                            </div>
                                        </Panel>
                                    </div>

                                    <Panel title="Participants">
                                        <label className="flex items-start gap-3 rounded-md border p-3 text-sm">
                                            <input
                                                name="does_not_involve_human_participants"
                                                type="checkbox"
                                                value="1"
                                                checked={doesNotInvolveHumanParticipants}
                                                className="mt-1 size-4 rounded border"
                                                onChange={(event) => {
                                                    setDoesNotInvolveHumanParticipants(event.target.checked);

                                                    if (!event.target.checked) {
                                                        setNonHumanStudyKind('');
                                                    }
                                                }}
                                            />
                                            <span>
                                                <span className="block font-medium">This protocol does not involve human participants.</span>
                                                <span className="text-muted-foreground">Use this for non-human, experimental, or animal studies.</span>
                                            </span>
                                        </label>
                                        {!doesNotInvolveHumanParticipants ? <input type="hidden" name="does_not_involve_human_participants" value="0" /> : null}
                                        <InputError message={formErrors.does_not_involve_human_participants} />

                                        {doesNotInvolveHumanParticipants ? (
                                            <div className="grid gap-4">
                                                <SelectField
                                                    label="Non-human Study Classification"
                                                    name="non_human_study_kind"
                                                    error={formErrors.non_human_study_kind}
                                                    value={nonHumanStudyKind}
                                                    onChange={setNonHumanStudyKind}
                                                    options={[
                                                        ['animal', 'Experimental / animal study'],
                                                        ['non_human', 'Other non-human study'],
                                                    ]}
                                                />
                                                <Textarea
                                                    label="Type and brief description of participants"
                                                    name="participant_description"
                                                    error={formErrors.participant_description}
                                                    description="For studies with no human participants, explain why no human participants are involved."
                                                />
                                            </div>
                                        ) : (
                                            <div className="grid gap-4 md:grid-cols-2">
                                                <Field label="Number of Participants" name="participant_count" type="number" error={formErrors.participant_count} />
                                                <Textarea label="Type and brief description of participants" name="participant_description" error={formErrors.participant_description} className="md:col-span-2" />
                                            </div>
                                        )}
                                    </Panel>

                                    <div className="grid gap-6 lg:grid-cols-2">
                                        <Panel title="Technical Review / Proposal Defense">
                                            <SelectField
                                                label="Has the Research Undergone Technical Review / Proposal Defense?"
                                                name="has_technical_review"
                                                error={formErrors.has_technical_review}
                                                options={[
                                                    ['yes', 'Yes'],
                                                    ['no', 'No'],
                                                ]}
                                            />
                                        </Panel>

                                        <Panel title="Other Research Ethics Committee Submission">
                                            <SelectField
                                                label="Has the Research Been Submitted to Another Research Ethics Committee?"
                                                name="has_other_rec_submission"
                                                error={formErrors.has_other_rec_submission}
                                                value={hasOtherRecSubmission}
                                                onChange={setHasOtherRecSubmission}
                                                options={[
                                                    ['yes', 'Yes'],
                                                    ['no', 'No'],
                                                ]}
                                            />
                                            {hasOtherRecSubmission === 'yes' ? (
                                                <Textarea
                                                    label="Other Research Ethics Committee Details"
                                                    name="another_rec_details"
                                                    error={formErrors.another_rec_details}
                                                    description="Include the research ethics committee name, status, and why SPUP Research Ethics Committee review is also needed."
                                                />
                                            ) : null}
                                        </Panel>
                                    </div>

                                    <Panel title="Brief Description of the Study">
                                        <Textarea label="Brief Description" name="brief_description" error={formErrors.brief_description} />
                                    </Panel>
                                </section>

                                <section className={currentStep === 'documents' ? 'grid gap-6' : 'hidden'}>
                                    <Panel icon={<Upload className="size-5" />} title="Protocol Documents">
                                        <div className="grid gap-4">
                                            {basicDocumentSlots.map((slot) => (
                                                <FileField key={slot.key} slot={slot} error={formErrors[`documents.${slot.key}`]} />
                                            ))}
                                        </div>
                                    </Panel>

                                    {!doesNotInvolveHumanParticipants ? (
                                        <Panel title="Informed Consent Form/s">
                                            <InputError message={formErrors.uses_informed_consent} />

                                            <InformedConsentRows
                                                rows={additionalConsentForms}
                                                errors={formErrors}
                                                onAdd={() => setAdditionalConsentForms((rows) => [...rows, createRow('additional-icf')])}
                                                onRemove={(id) => setAdditionalConsentForms((rows) => rows.filter((row) => row.id !== id))}
                                            />

                                            <ConsentRows
                                                title="Assent Forms"
                                                addLabel="Add assent form"
                                                rows={assentForms}
                                                metadataName="assent_forms"
                                                fileName="assent_documents"
                                                errors={formErrors}
                                                onAdd={() => setAssentForms((rows) => [...rows, createRow('assent')])}
                                                onRemove={(id) => setAssentForms((rows) => rows.filter((row) => row.id !== id))}
                                            />

                                            <ConsentRows
                                                title="Parent/Guardian Consent Forms"
                                                addLabel="Add parent/guardian consent"
                                                rows={parentGuardianConsentForms}
                                                metadataName="parent_guardian_consent_forms"
                                                fileName="parent_guardian_consent_documents"
                                                errors={formErrors}
                                                onAdd={() => setParentGuardianConsentForms((rows) => [...rows, createRow('guardian-consent')])}
                                                onRemove={(id) => setParentGuardianConsentForms((rows) => rows.filter((row) => row.id !== id))}
                                            />
                                        </Panel>
                                    ) : null}

                                    <Panel title="Supplementary Protocol Documents">
                                        <div className="grid gap-4">
                                            {supplementaryDocumentSlots.map((slot) => (
                                                <FileField key={slot.key} slot={slot} error={formErrors[`documents.${slot.key}`]} />
                                            ))}
                                        </div>

                                        <DynamicRows
                                            rows={customSupportingDocuments}
                                            title="Other Supporting Documents"
                                            addLabel="Add other supporting document"
                                            onAdd={() => setCustomSupportingDocuments((rows) => [...rows, createRow('custom-document')])}
                                        >
                                            {customSupportingDocuments.map((row, index) => (
                                                <div key={row.id} className={removableDocumentRowClass}>
                                                    <input type="hidden" name={`custom_supporting_documents[${index}][client_id]`} value={row.id} />
                                                    <Field
                                                        label="Other Supporting Document Name"
                                                        name={`custom_supporting_documents[${index}][label]`}
                                                        error={formErrors[`custom_supporting_documents.${index}.label`]}
                                                    />
                                                    <FileInput
                                                        label="Other Supporting Document File"
                                                        name={`custom_supporting_document_files[${row.id}]`}
                                                        error={formErrors[`custom_supporting_document_files.${row.id}`]}
                                                    />
                                                    <RemoveRowButton placement="corner" onClick={() => setCustomSupportingDocuments((rows) => rows.filter((item) => item.id !== row.id))} />
                                                </div>
                                            ))}
                                        </DynamicRows>
                                    </Panel>
                                </section>

                                <section className={currentStep === 'review' ? 'grid gap-6' : 'hidden'}>
                                    <Panel icon={<FileText className="size-5" />} title="Review and Confirmation">
                                        <p className="text-sm leading-6 text-muted-foreground">
                                            Review the protocol details, study basis, and uploaded documents before final submission. After submitting, the PI email address must be verified before the protocol appears in the chair queue.
                                        </p>
                                        <label className="flex items-start gap-3 text-sm">
                                            <input name="submission_confirmation" type="checkbox" value="1" className="mt-1 size-4 rounded border" />
                                            <span>I confirm that the submitted information is complete and accurate.</span>
                                        </label>
                                        <InputError message={formErrors.submission_confirmation} />
                                    </Panel>
                                </section>

                                <div className="flex flex-col gap-3 border-t pt-6 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        {currentStepIndex > 0 ? (
                                            <Button type="button" variant="outline" disabled={processing} onClick={() => setCurrentStep(steps[currentStepIndex - 1].key)}>
                                                Back
                                            </Button>
                                        ) : null}
                                    </div>
                                    <div className="flex flex-col gap-3 sm:flex-row sm:justify-end">
                                        {currentStepIndex < steps.length - 1 ? (
                                            <Button type="button" disabled={processing} onClick={() => setCurrentStep(steps[currentStepIndex + 1].key)}>
                                                Next
                                            </Button>
                                        ) : (
                                            <Button type="submit" disabled={processing}>
                                                <Send />
                                                {processing ? 'Submitting' : 'Submit'}
                                            </Button>
                                        )}
                                    </div>
                                </div>

                                {progress && (
                                    <progress value={progress.percentage} max="100" className="h-2 w-full">
                                        {progress.percentage}%
                                    </progress>
                                )}
                            </>
                        );
                    }}
                </Form>
            </main>
        </>
    );
}

function Panel({
    children,
    className = '',
    icon,
    title,
}: {
    children: ReactNode;
    className?: string;
    icon?: ReactNode;
    title: string;
}) {
    return (
        <section className={`grid gap-4 rounded-md border p-4 ${className}`}>
            <div className="flex items-center gap-2">
                {icon}
                <h2 className="text-lg font-semibold">{title}</h2>
            </div>
            {children}
        </section>
    );
}

function DynamicRows({
    addLabel,
    children,
    onAdd,
    rows,
    title,
}: {
    addLabel: string;
    children: ReactNode;
    onAdd: () => void;
    rows: DynamicRow[];
    title: string;
}) {
    return (
        <div className="grid gap-3">
            <div className="flex flex-wrap items-center justify-between gap-3">
                {title ? <h3 className="text-base font-semibold">{title}</h3> : <span />}
                <Button type="button" variant="outline" size="sm" onClick={onAdd}>
                    <Plus />
                    {addLabel}
                </Button>
            </div>
            {rows.length > 0 ? children : <p className="rounded-md border border-dashed p-4 text-sm text-muted-foreground">No entries added.</p>}
        </div>
    );
}

function InformedConsentRows({
    errors,
    onAdd,
    onRemove,
    rows,
}: {
    errors: FormErrors;
    onAdd: () => void;
    onRemove: (id: string) => void;
    rows: DynamicRow[];
}) {
    return (
        <div className="grid gap-3 rounded-md border p-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h3 className="text-base font-semibold">Informed Consent Participants</h3>
                <Button type="button" variant="outline" size="sm" onClick={onAdd}>
                    <Plus />
                    Add informed consent form
                </Button>
            </div>

            <div className={documentRowClass}>
                <Field
                    label="1. Participant"
                    name="informed_consent_form_participants"
                    error={errors.informed_consent_form_participants}
                />
                <FileInput
                    label="Informed Consent Form"
                    name="documents[informedConsentForm]"
                    error={errors['documents.informedConsentForm']}
                />
            </div>

            {rows.map((row, index) => (
                <div key={row.id} className={removableDocumentRowClass}>
                    <input type="hidden" name={`additional_informed_consent_forms[${index}][client_id]`} value={row.id} />
                    <Field
                        label={`${index + 2}. Participant`}
                        name={`additional_informed_consent_forms[${index}][participant_label]`}
                        error={errors[`additional_informed_consent_forms.${index}.participant_label`]}
                    />
                    <FileInput
                        label="Informed Consent Form"
                        name={`additional_informed_consent_documents[${row.id}]`}
                        error={errors[`additional_informed_consent_documents.${row.id}`]}
                    />
                    <RemoveRowButton placement="corner" onClick={() => onRemove(row.id)} />
                </div>
            ))}
        </div>
    );
}

function ConsentRows({
    addLabel,
    errors,
    fileName,
    metadataName,
    onAdd,
    onRemove,
    rows,
    title,
}: {
    addLabel: string;
    errors: FormErrors;
    fileName: string;
    metadataName: string;
    onAdd: () => void;
    onRemove: (id: string) => void;
    rows: DynamicRow[];
    title: string;
}) {
    return (
        <DynamicRows rows={rows} title={title} addLabel={addLabel} onAdd={onAdd}>
            {rows.map((row, index) => (
                <div key={row.id} className={removableDocumentRowClass}>
                    <input type="hidden" name={`${metadataName}[${index}][client_id]`} value={row.id} />
                    <Field
                        label={`${index + 1}. Participant`}
                        name={`${metadataName}[${index}][participant_label]`}
                        error={errors[`${metadataName}.${index}.participant_label`]}
                    />
                    <FileInput label="File" name={`${fileName}[${row.id}]`} error={errors[`${fileName}.${row.id}`]} />
                    <RemoveRowButton placement="corner" onClick={() => onRemove(row.id)} />
                </div>
            ))}
        </DynamicRows>
    );
}

function RemoveRowButton({
    disabled = false,
    onClick,
    placement = 'inline',
}: {
    disabled?: boolean;
    onClick: () => void;
    placement?: 'corner' | 'inline';
}) {
    return (
        <div className={placement === 'corner' ? 'absolute right-3 top-3' : 'flex justify-end'}>
            <Button type="button" variant="ghost" size="icon" disabled={disabled} onClick={onClick} aria-label="Remove row">
                <X />
            </Button>
        </div>
    );
}

function Field({
    className = '',
    error,
    label,
    name,
    type = 'text',
}: {
    className?: string;
    error?: string;
    label: string;
    name: string;
    type?: string;
}) {
    return (
        <div className={`grid gap-2 ${className}`}>
            <Label htmlFor={name}>{label}</Label>
            <Input id={name} name={name} type={type} />
            <InputError message={error} />
        </div>
    );
}

function Textarea({
    className = '',
    description,
    error,
    label,
    name,
}: {
    className?: string;
    description?: string;
    error?: string;
    label: string;
    name: string;
}) {
    return (
        <div className={`grid gap-2 ${className}`}>
            <Label htmlFor={name}>{label}</Label>
            <textarea
                id={name}
                name={name}
                className="min-h-28 rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
            />
            {description ? <p className="text-sm text-muted-foreground">{description}</p> : null}
            <InputError message={error} />
        </div>
    );
}

function SelectField({
    error,
    label,
    name,
    onChange,
    options,
    value,
}: {
    error?: string;
    label: string;
    name: string;
    onChange?: (value: string) => void;
    options: readonly (readonly [string, string])[];
    value?: string;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={name}>{label}</Label>
            <select
                id={name}
                name={name}
                className="h-9 rounded-md border border-input bg-background px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                defaultValue={value === undefined ? '' : undefined}
                value={value}
                onChange={(event) => onChange?.(event.target.value)}
            >
                <option value="" disabled>
                    Select one
                </option>
                {options.map(([value, optionLabel]) => (
                    <option key={value} value={value}>
                        {optionLabel}
                    </option>
                ))}
            </select>
            <InputError message={error} />
        </div>
    );
}

function MonthYearField({
    error,
    label,
    month,
    name,
    onMonthChange,
    onYearChange,
    year,
    years,
}: {
    error?: string;
    label: string;
    month: string;
    name: string;
    onMonthChange: (value: string) => void;
    onYearChange: (value: string) => void;
    year: string;
    years: string[];
}) {
    const monthId = `${name}_month`;
    const yearId = `${name}_year`;
    const value = month && year ? `${year}-${month}` : '';

    return (
        <div className="grid gap-2">
            <Label htmlFor={monthId}>{label}</Label>
            <input type="hidden" name={name} value={value} />
            <div className="grid gap-2 sm:grid-cols-2">
                <select
                    id={monthId}
                    className="h-9 rounded-md border border-input bg-background px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                    value={month}
                    onChange={(event) => onMonthChange(event.target.value)}
                >
                    <option value="" disabled>
                        Month
                    </option>
                    {monthOptions.map(([value, optionLabel]) => (
                        <option key={value} value={value}>
                            {optionLabel}
                        </option>
                    ))}
                </select>
                <select
                    id={yearId}
                    className="h-9 rounded-md border border-input bg-background px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                    value={year}
                    onChange={(event) => onYearChange(event.target.value)}
                >
                    <option value="" disabled>
                        Year
                    </option>
                    {years.map((value) => (
                        <option key={value} value={value}>
                            {value}
                        </option>
                    ))}
                </select>
            </div>
            <InputError message={error} />
        </div>
    );
}

function FileField({
    error,
    slot,
}: {
    error?: string;
    slot: DocumentSlot;
}) {
    return <FileInput label={slot.label} name={`documents[${slot.key}]`} error={error} required={slot.required} />;
}

function FileInput({
    error,
    label,
    name,
    required = false,
}: {
    error?: string;
    label: string;
    name: string;
    required?: boolean;
}) {
    return <FileUploadField label={label} name={name} accept={acceptedFileTypes} error={error} required={required} />;
}
