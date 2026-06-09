import { Head, Link } from '@inertiajs/react';
import { DemoRoleSwitcher } from '@/components/preview/demo-role-switcher';
import { PageHeader } from '@/components/preview/page-header';
import { index as adminUsersIndex, show as adminUsersShow } from '@/routes/admin/users';

type AdminUserRow = {
    id: string;
    name: string;
    email: string;
    role: string;
    status: string;
    chatbot_count: number;
};

export default function AdminUsersIndex({ users }: { users: AdminUserRow[] }) {
    return (
        <>
            <Head title="Users" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    eyebrow="Admin Preview"
                    title="Platform users"
                    description="Review the global customer list, status, and chatbot ownership from the admin side."
                    actions={<DemoRoleSwitcher />}
                />
                <section className="overflow-hidden rounded-[28px] border border-sidebar-border/70 bg-card shadow-sm">
                    <div className="grid grid-cols-[1.3fr_1.4fr_120px_120px_120px] gap-4 border-b border-sidebar-border/70 px-6 py-4 text-xs font-semibold uppercase tracking-[0.2em] text-muted-foreground">
                        <span>Name</span>
                        <span>Email</span>
                        <span>Role</span>
                        <span>Status</span>
                        <span>Chatbots</span>
                    </div>
                    {users.map((user) => (
                        <Link
                            key={user.id}
                            href={adminUsersShow(user.id, {
                                query: { demo: 1, demo_role: 'admin' },
                            })}
                            className="grid grid-cols-[1.3fr_1.4fr_120px_120px_120px] gap-4 border-b border-sidebar-border/50 px-6 py-4 text-sm last:border-b-0 hover:bg-background/60"
                        >
                            <span className="font-medium">{user.name}</span>
                            <span className="text-muted-foreground">{user.email}</span>
                            <span className="capitalize">{user.role}</span>
                            <span className="capitalize">{user.status}</span>
                            <span>{user.chatbot_count}</span>
                        </Link>
                    ))}
                </section>
            </div>
        </>
    );
}

AdminUsersIndex.layout = {
    breadcrumbs: [
        {
            title: 'Users',
            href: adminUsersIndex({ query: { demo: 1, demo_role: 'admin' } }),
        },
    ],
};
