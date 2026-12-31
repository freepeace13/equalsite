import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@equalsite/ui';
import { Link, usePage } from '@inertiajs/react';
import {
    BookOpen,
    ClipboardList,
    FolderGit2,
    Globe,
    LayoutGrid,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import audit from '@/routes/audit';
import sites from '@/routes/sites';
import { dashboard } from '@/routes';
import type { BreadcrumbItem, NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Sites',
        href: sites.index(),
        icon: Globe,
    },
    {
        title: 'Audits',
        href: audit.index(),
        icon: ClipboardList,
    },
];

export function AppSidebar({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItem[];
}) {
    const { sourceUrl } = usePage().props;
    const footerNavItems: NavItem[] = [
        { title: 'Source code', href: sourceUrl, icon: FolderGit2 },
        { title: 'Documentation', href: `${sourceUrl}#readme`, icon: BookOpen },
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} breadcrumbs={breadcrumbs} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
