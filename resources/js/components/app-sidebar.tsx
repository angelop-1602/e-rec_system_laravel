import { Link, usePage } from '@inertiajs/react';
import { Archive, ClipboardList, FileCheck2, Inbox, LayoutGrid, ListChecks, Users } from 'lucide-react';
import { index as chairArchive } from '@/actions/App/Http/Controllers/Rec/ChairArchiveController';
import { index as chairDashboard } from '@/actions/App/Http/Controllers/Rec/ChairDashboardController';
import { index as chairDecisions } from '@/actions/App/Http/Controllers/Rec/ChairDecisionMonitoringController';
import { index as chairQueue } from '@/actions/App/Http/Controllers/Rec/ChairQueueController';
import { index as chairReviewers } from '@/actions/App/Http/Controllers/Rec/ChairReviewerController';
import { index as chairReviews } from '@/actions/App/Http/Controllers/Rec/ChairReviewMonitoringController';
import { index as reviewerQueue } from '@/actions/App/Http/Controllers/Rec/ReviewerDashboardController';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

const platformNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
        match: 'exact',
    },
];

export function AppSidebar() {
    const { auth } = usePage().props;
    const roles = new Set(auth.roles ?? []);
    const canUseChairWorkspace = roles.has('chair') || roles.has('admin');
    const canUseReviewerWorkspace = roles.has('reviewer') || roles.has('admin');
    const hasRecWorkspace = canUseChairWorkspace || canUseReviewerWorkspace;
    const logoHref = canUseChairWorkspace ? chairDashboard() : canUseReviewerWorkspace ? reviewerQueue() : dashboard();

    const chairNavItems: NavItem[] = canUseChairWorkspace ? [
        {
            title: 'Overview',
            href: chairDashboard(),
            icon: LayoutGrid,
            match: 'exact',
        },
        {
            title: 'Protocol Queue',
            href: chairQueue(),
            icon: Inbox,
        },
        {
            title: 'Review Monitoring',
            href: chairReviews(),
            icon: ListChecks,
        },
        {
            title: 'Reviewers',
            href: chairReviewers(),
            icon: Users,
        },
        {
            title: 'Decisions',
            href: chairDecisions(),
            icon: FileCheck2,
        },
        {
            title: 'Archive',
            href: chairArchive(),
            icon: Archive,
        },
    ] : [];

    const reviewerNavItems: NavItem[] = canUseReviewerWorkspace ? [
        {
            title: 'Assignments',
            href: reviewerQueue(),
            icon: ClipboardList,
        },
    ] : [];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={logoHref} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                {!hasRecWorkspace && <NavMain items={platformNavItems} />}
                <NavMain label="REC Chair" items={chairNavItems} />
                <NavMain label="REC Reviewer" items={reviewerNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
