import { Link, usePage } from '@inertiajs/react';
import {
    CreditCard,
    LayoutGrid,
    MessageSquareText,
    Settings2,
    Shield,
    Users,
} from 'lucide-react';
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
import { billing, dashboard, usage } from '@/routes';
import { billing as adminBilling, dashboard as adminDashboard, settings as adminSettings } from '@/routes/admin';
import { index as adminChatbotsIndex } from '@/routes/admin/chatbots';
import { index as adminUsersIndex } from '@/routes/admin/users';
import { index as chatbotsIndex } from '@/routes/chatbots';
import { edit as editProfile } from '@/routes/profile';
import type { Auth, NavItem } from '@/types';

export function AppSidebar() {
    const { auth } = usePage<{ auth: Auth }>().props;
    const isAdminView = auth.demo.enabled
        ? auth.demo.role === 'admin'
        : auth.user?.role === 'admin';
    const previewOptions = auth.demo.enabled
        ? { query: { demo: 1, demo_role: auth.demo.role } }
        : undefined;

    const mainNavItems: NavItem[] = isAdminView
        ? [
              {
                  title: 'Admin Dashboard',
                  href: adminDashboard(previewOptions),
                  icon: Shield,
              },
              {
                  title: 'Users',
                  href: adminUsersIndex(previewOptions),
                  icon: Users,
              },
              {
                  title: 'Chatbots',
                  href: adminChatbotsIndex(previewOptions),
                  icon: MessageSquareText,
              },
              {
                  title: 'Billing',
                  href: adminBilling(previewOptions),
                  icon: CreditCard,
              },
              {
                  title: 'Settings',
                  href: adminSettings(previewOptions),
                  icon: Settings2,
              },
          ]
        : [
              {
                  title: 'Dashboard',
                  href: dashboard(previewOptions),
                  icon: LayoutGrid,
              },
              {
                  title: 'My Chatbots',
                  href: chatbotsIndex(previewOptions),
                  icon: MessageSquareText,
              },
              {
                  title: 'Usage',
                  href: usage(previewOptions),
                  icon: LayoutGrid,
              },
              {
                  title: 'Billing',
                  href: billing(previewOptions),
                  icon: CreditCard,
              },
              {
                  title: 'Settings',
                  href: editProfile(),
                  icon: Settings2,
              },
          ];

    const homeHref = isAdminView
        ? adminDashboard(previewOptions)
        : dashboard(previewOptions);

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={homeHref} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
