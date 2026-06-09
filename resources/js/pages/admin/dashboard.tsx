import { Head, Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { DemoRoleSwitcher } from '@/components/preview/demo-role-switcher';
import { PageHeader } from '@/components/preview/page-header';
import { StatCard } from '@/components/preview/stat-card';
import { dashboard as adminDashboard } from '@/routes/admin';
import { index as adminUsersIndex } from '@/routes/admin/users';

type AdminDashboardProps = {
    stats: Array<{ label: string; value: string; hint?: string }>;
    recentUsers: Array<{ id: string; name: string; email: string }>;
    recentChatbots: Array<{ id: string; name: string; owner: string; domain: string }>;
};

export default function AdminDashboardPage({
    stats,
    recentUsers,
    recentChatbots,
}: AdminDashboardProps) {
    return (
        <>
            <Head title="Admin Dashboard" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    eyebrow="Admin Preview"
                    title="Platform oversight"
                    description="This dashboard previews the operator view across users, chatbot inventory, and early billing signals."
                    actions={<DemoRoleSwitcher />}
                />
                <div className="grid gap-4 md:grid-cols-3">
                    {stats.map((stat) => (
                        <StatCard
                            key={stat.label}
                            label={stat.label}
                            value={stat.value}
                            hint={stat.hint}
                        />
                    ))}
                </div>
                <div className="grid gap-6 xl:grid-cols-2">
                    <section className="rounded-[28px] border border-sidebar-border/70 bg-card p-6 shadow-sm">
                        <div className="flex items-center justify-between gap-3">
                            <h2 className="text-lg font-semibold">Recent users</h2>
                            <Link
                                href={adminUsersIndex({
                                    query: { demo: 1, demo_role: 'admin' },
                                })}
                                className="inline-flex items-center gap-2 text-sm font-medium"
                            >
                                Open users
                                <ArrowRight className="size-4" />
                            </Link>
                        </div>
                        <div className="mt-4 grid gap-3">
                            {recentUsers.map((user) => (
                                <div
                                    key={user.id}
                                    className="rounded-[20px] border border-sidebar-border/70 bg-background/70 p-4"
                                >
                                    <p className="font-medium">{user.name}</p>
                                    <p className="text-sm text-muted-foreground">{user.email}</p>
                                </div>
                            ))}
                        </div>
                    </section>
                    <section className="rounded-[28px] border border-sidebar-border/70 bg-card p-6 shadow-sm">
                        <h2 className="text-lg font-semibold">Recent chatbots</h2>
                        <div className="mt-4 grid gap-3">
                            {recentChatbots.map((chatbot) => (
                                <div
                                    key={chatbot.id}
                                    className="rounded-[20px] border border-sidebar-border/70 bg-background/70 p-4"
                                >
                                    <p className="font-medium">{chatbot.name}</p>
                                    <p className="text-sm text-muted-foreground">
                                        {chatbot.owner} • {chatbot.domain}
                                    </p>
                                </div>
                            ))}
                        </div>
                    </section>
                </div>
            </div>
        </>
    );
}

AdminDashboardPage.layout = {
    breadcrumbs: [
        {
            title: 'Admin Dashboard',
            href: adminDashboard({ query: { demo: 1, demo_role: 'admin' } }),
        },
    ],
};
