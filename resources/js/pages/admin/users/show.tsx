import { Head, setLayoutProps } from '@inertiajs/react';
import { DemoRoleSwitcher } from '@/components/preview/demo-role-switcher';
import { PageHeader } from '@/components/preview/page-header';
import { show as adminUsersShow } from '@/routes/admin/users';

type AdminUserDetail = {
    id: string;
    name: string;
    email: string;
    status: string;
    role: string;
    plan: string;
    chatbots: Array<{ id: string; name: string; domain: string; status: string }>;
};

export default function AdminUserShow({ user }: { user: AdminUserDetail }) {
    setLayoutProps({
        breadcrumbs: [
            {
                title: 'User Details',
                href: adminUsersShow(user.id, {
                    query: { demo: 1, demo_role: 'admin' },
                }),
            },
        ],
    });

    return (
        <>
            <Head title={user.name} />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    eyebrow="Admin Preview"
                    title={user.name}
                    description="Preview the support-side detail view for one customer account, including subscription context and chatbot inventory."
                    actions={<DemoRoleSwitcher />}
                />
                <div className="grid gap-6 xl:grid-cols-[0.8fr_1.2fr]">
                    <section className="rounded-[28px] border border-sidebar-border/70 bg-card p-6 shadow-sm">
                        <div className="space-y-4">
                            <Meta label="Email" value={user.email} />
                            <Meta label="Plan" value={user.plan} />
                            <Meta label="Role" value={user.role} />
                            <Meta label="Status" value={user.status} />
                        </div>
                    </section>
                    <section className="rounded-[28px] border border-sidebar-border/70 bg-card p-6 shadow-sm">
                        <h2 className="text-lg font-semibold">Owned chatbots</h2>
                        <div className="mt-4 grid gap-3">
                            {user.chatbots.map((chatbot) => (
                                <div
                                    key={chatbot.id}
                                    className="rounded-[20px] border border-sidebar-border/70 bg-background/70 p-4"
                                >
                                    <p className="font-medium">{chatbot.name}</p>
                                    <p className="text-sm text-muted-foreground">
                                        {chatbot.domain} • {chatbot.status}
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

function Meta({ label, value }: { label: string; value: string }) {
    return (
        <div className="rounded-[20px] border border-sidebar-border/70 bg-background/70 p-4">
            <p className="text-xs font-semibold uppercase tracking-[0.22em] text-muted-foreground">
                {label}
            </p>
            <p className="mt-2 text-sm">{value}</p>
        </div>
    );
}
