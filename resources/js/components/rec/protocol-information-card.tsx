import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

type SubmitterInformation = {
    contactNumber: string;
    department: string | null;
    email: string;
    institution: string | null;
    name: string;
};

type InformationItem = {
    key: string;
    label: string;
    value: string;
    wide?: boolean;
};

type InformationSection = {
    items: InformationItem[];
    title: string;
};

export type ProtocolInformation = {
    currentApprovedVersionNumber: number | null;
    currentReviewCycleNumber: number | null;
    currentVersionNumber: number | null;
    payload: Record<string, unknown>;
    protocolCode: string | null;
    reviewRouteLabel: string | null;
    statusLabel: string;
    submitter: SubmitterInformation;
    title: string;
};

const natureOfStudyLabels: Record<string, string> = {
    doctoral_dissertation: 'Doctoral Dissertation',
    faculty_staff_research: 'Faculty/Staff Research',
    funded_research: 'Funded Research',
    masters_thesis: "Master's Thesis",
    others: 'Others',
    undergraduate_thesis: 'Undergraduate Thesis',
};

const typeOfStudyLabels: Record<string, string> = {
    biomedical_studies: 'Biomedical Studies',
    clinical_trials: 'Clinical Trials',
    health_operations: 'Health Operations',
    others: 'Others',
    public_health_research: 'Public Health Research',
    social_behavioral: 'Social/Behavioral',
};

const studySiteLabels: Record<string, string> = {
    outside_university: 'Research outside the University',
    within_university: 'Research within the University',
};

const fundingSourceLabels: Record<string, string> = {
    government_funded: 'Government-Funded',
    institution_funded: 'Institution-Funded',
    others: 'Others',
    pharmaceutical_company: 'Pharmaceutical Company',
    research_grant: 'Research Grant',
    scholarship: 'Scholarship',
    self_funded: 'Self-Funded',
};

const studyTypeLabels: Record<string, string> = {
    animal: 'Animal / experimental study',
    human: 'Human-participant study',
    non_human: 'Other non-human study',
};

const nonHumanStudyLabels: Record<string, string> = {
    animal: 'Experimental / animal study',
    non_human: 'Other non-human study',
};

export default function ProtocolInformationCard({
    currentApprovedVersionNumber,
    currentReviewCycleNumber,
    currentVersionNumber,
    payload,
    protocolCode,
    reviewRouteLabel,
    statusLabel,
    submitter,
    title,
}: {
    currentApprovedVersionNumber: number | null;
    currentReviewCycleNumber: number | null;
    currentVersionNumber: number | null;
    payload: Record<string, unknown>;
    protocolCode: string | null;
    reviewRouteLabel: string | null;
    statusLabel: string;
    submitter: SubmitterInformation;
    title: string;
}) {
    const sections = buildInformationSections({
        currentApprovedVersionNumber,
        currentReviewCycleNumber,
        currentVersionNumber,
        payload,
        protocolCode,
        reviewRouteLabel,
        statusLabel,
        submitter,
        title,
    });

    return (
        <Card className="gap-5">
            <CardHeader>
                <CardTitle>Protocol Information</CardTitle>
            </CardHeader>
            <CardContent className="grid gap-6">
                {sections.map((section) => (
                    <section
                        key={section.title}
                        className="grid gap-3 border-t pt-4 first:border-t-0 first:pt-0"
                    >
                        <h2 className="text-sm font-semibold">
                            {section.title}
                        </h2>
                        <dl className="grid gap-x-6 gap-y-4 md:grid-cols-2 xl:grid-cols-3">
                            {section.items.map((item) => (
                                <div
                                    key={item.key}
                                    className={
                                        item.wide
                                            ? 'grid gap-1 xl:col-span-3'
                                            : 'grid gap-1'
                                    }
                                >
                                    <dt className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                                        {item.label}
                                    </dt>
                                    <dd className="text-sm whitespace-pre-wrap">
                                        {item.value || 'Not provided'}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    </section>
                ))}
            </CardContent>
        </Card>
    );
}

function buildInformationSections({
    currentApprovedVersionNumber,
    currentReviewCycleNumber,
    currentVersionNumber,
    payload,
    protocolCode,
    reviewRouteLabel,
    statusLabel,
    submitter,
    title,
}: {
    currentApprovedVersionNumber: number | null;
    currentReviewCycleNumber: number | null;
    currentVersionNumber: number | null;
    payload: Record<string, unknown>;
    protocolCode: string | null;
    reviewRouteLabel: string | null;
    statusLabel: string;
    submitter: SubmitterInformation;
    title: string;
}): InformationSection[] {
    return [
        {
            title: 'Record',
            items: [
                item('protocolCode', 'SPUP REC Code', protocolCode),
                item('status', 'Status', statusLabel),
                item('route', 'Review Route', reviewRouteLabel || 'Unrouted'),
                item(
                    'currentVersion',
                    'Current Version',
                    currentVersionNumber ? `V${currentVersionNumber}` : null,
                ),
                item(
                    'approvedVersion',
                    'Current Approved Version',
                    currentApprovedVersionNumber
                        ? `V${currentApprovedVersionNumber}`
                        : null,
                ),
                item(
                    'currentCycle',
                    'Current Review Cycle',
                    currentReviewCycleNumber
                        ? `Cycle ${currentReviewCycleNumber}`
                        : null,
                ),
                item('title', 'Protocol Title', title, true),
            ],
        },
        {
            title: 'Principal Investigator',
            items: [
                item(
                    'piName',
                    'Principal Investigator Name',
                    stringValue(payload, 'piName') || submitter.name,
                ),
                item(
                    'piEmail',
                    'Principal Investigator Email Address',
                    stringValue(payload, 'piEmailAddress') || submitter.email,
                ),
                item(
                    'piContact',
                    'Principal Investigator Contact Number',
                    stringValue(payload, 'piContactNumber') ||
                        submitter.contactNumber,
                ),
                item(
                    'piPosition',
                    'Principal Investigator Position',
                    stringValue(payload, 'piPosition'),
                ),
                item(
                    'piInstitution',
                    'Principal Investigator Institution',
                    stringValue(payload, 'piInstitution') ||
                        submitter.institution,
                ),
                item(
                    'piDepartment',
                    'Principal Investigator Department',
                    stringValue(payload, 'piDepartment') ||
                        submitter.department,
                ),
                item(
                    'piAddress',
                    'Principal Investigator Address',
                    stringValue(payload, 'piAddress'),
                    true,
                ),
            ],
        },
        {
            title: 'Study Details',
            items: [
                item(
                    'natureOfStudy',
                    'Nature of Study',
                    choiceLabel(
                        natureOfStudyLabels,
                        stringValue(payload, 'natureOfStudy'),
                    ),
                ),
                item(
                    'natureOfStudyOther',
                    'Nature of Study Other Text',
                    stringValue(payload, 'natureOfStudyOther'),
                ),
                item(
                    'typeOfStudy',
                    'Type of Study',
                    choiceLabel(
                        typeOfStudyLabels,
                        stringValue(payload, 'typeOfStudy'),
                    ),
                ),
                item(
                    'typeOfStudyOther',
                    'Type of Study Other Text',
                    stringValue(payload, 'typeOfStudyOther'),
                ),
                item(
                    'studySite',
                    'Study Site',
                    choiceLabel(
                        studySiteLabels,
                        stringValue(payload, 'studySite'),
                    ),
                ),
                item(
                    'studySiteDetails',
                    'Study Site Details',
                    stringValue(payload, 'studySiteDetails'),
                ),
                item(
                    'fundingSource',
                    'Source of Funding',
                    choiceLabel(
                        fundingSourceLabels,
                        stringValue(payload, 'fundingSource'),
                    ),
                ),
                item(
                    'fundingSourceOther',
                    'Funding Source Other Text',
                    stringValue(payload, 'fundingSourceOther'),
                ),
                item(
                    'startDate',
                    'Expected Data Collection Start',
                    formatMonthYear(stringValue(payload, 'startDate')),
                ),
                item(
                    'endDate',
                    'Expected Study Completion',
                    formatMonthYear(stringValue(payload, 'endDate')),
                ),
                item(
                    'hasTechnicalReview',
                    'Has the Research Undergone Technical Review / Proposal Defense?',
                    yesNoLabel(stringValue(payload, 'hasTechnicalReview')),
                ),
                item(
                    'hasOtherRecSubmission',
                    'Has the Research Been Submitted to Another Research Ethics Committee?',
                    yesNoLabel(stringValue(payload, 'hasOtherRecSubmission')),
                ),
                item(
                    'anotherRecDetails',
                    'Other Research Ethics Committee Details',
                    stringValue(payload, 'anotherRecDetails'),
                    true,
                ),
            ],
        },
        {
            title: 'Participants',
            items: [
                item(
                    'studyType',
                    'Study Type',
                    choiceLabel(
                        studyTypeLabels,
                        stringValue(payload, 'studyType'),
                    ),
                ),
                item(
                    'nonHumanStudyKind',
                    'Non-human Study Classification',
                    choiceLabel(
                        nonHumanStudyLabels,
                        stringValue(payload, 'nonHumanStudyKind'),
                    ),
                ),
                item(
                    'participantCount',
                    'Number of Participants',
                    numberValue(payload, 'participantCount'),
                ),
                item(
                    'participantDescription',
                    'Type and Brief Description of Participants',
                    stringValue(payload, 'participantDescription'),
                    true,
                ),
            ],
        },
        {
            title: 'Research Team and Description',
            items: [
                item('adviser', 'Adviser Name', adviserValue(payload)),
                item(
                    'coResearchers',
                    'Co-researchers',
                    coResearchersValue(payload),
                    true,
                ),
                item(
                    'briefDescription',
                    'Brief Description of the Study',
                    stringValue(payload, 'briefDescription'),
                    true,
                ),
            ],
        },
    ];
}

function item(
    key: string,
    label: string,
    value: string | number | null | undefined,
    wide = false,
): InformationItem {
    return {
        key,
        label,
        value:
            value === null || value === undefined || value === ''
                ? 'Not provided'
                : String(value),
        wide,
    };
}

function stringValue(payload: Record<string, unknown>, key: string): string {
    return typeof payload[key] === 'string' ? payload[key].trim() : '';
}

function numberValue(payload: Record<string, unknown>, key: string): string {
    const value = payload[key];

    if (typeof value === 'number' && Number.isFinite(value)) {
        return String(value);
    }

    if (typeof value === 'string' && value.trim()) {
        return value.trim();
    }

    return '';
}

function choiceLabel(labels: Record<string, string>, value: string): string {
    return value ? (labels[value] ?? value) : '';
}

function yesNoLabel(value: string): string {
    if (value === 'yes') {
        return 'Yes';
    }

    if (value === 'no') {
        return 'No';
    }

    return '';
}

function formatMonthYear(value: string): string {
    if (!value) {
        return '';
    }

    const [yearText, monthText] = value.split('-');
    const year = Number(yearText);
    const month = Number(monthText);

    if (
        !Number.isInteger(year) ||
        !Number.isInteger(month) ||
        month < 1 ||
        month > 12
    ) {
        return value;
    }

    return new Intl.DateTimeFormat('en-US', {
        month: 'long',
        year: 'numeric',
    }).format(new Date(Date.UTC(year, month - 1, 1)));
}

function adviserValue(payload: Record<string, unknown>): string {
    const advisers = recordArray(payload.advisers);
    const adviser = advisers.at(0);

    return adviser ? stringValue(adviser, 'name') : '';
}

function coResearchersValue(payload: Record<string, unknown>): string {
    const coResearchers = recordArray(payload.coResearchers)
        .map((entry) => stringValue(entry, 'name'))
        .filter(Boolean);

    return coResearchers.length > 0 ? coResearchers.join('\n') : '';
}

function recordArray(value: unknown): Record<string, unknown>[] {
    if (!Array.isArray(value)) {
        return [];
    }

    return value.filter(
        (entry): entry is Record<string, unknown> =>
            Boolean(entry) &&
            typeof entry === 'object' &&
            !Array.isArray(entry),
    );
}
