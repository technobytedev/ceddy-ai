import { Head, Link } from '@inertiajs/react';
import { DemoRoleSwitcher } from '@/components/preview/demo-role-switcher';
import { PageHeader } from '@/components/preview/page-header';
import { index as adminChatbotsIndex, show as adminChatbotsShow } from '@/routes/admin/chatbots';

type AdminChatbotRow = {
    id: string;
    name: string;
    owner: string;
    domain: string;
    status: string;
    created_at: string;
};

export default function AdminChatbotsIndex({
    chatbots,
}: {
    chatbots: AdminChatbotRow[];
}) {
    return (
        <>
            <Head title="Admin Chatbots" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    eyebrow="Admin Preview"
                    title="All chatbots"
                    description="This is the platform-wide inventory for moderation, troubleshooting, and product oversight."
                    actions={<DemoRoleSwitcher />}
                />
                <section className="overflow-hidden rounded-[28px] border border-sidebar-border/70 bg-card shadow-sm">
                    <div className="grid grid-cols-[1.1fr_1fr_1.1fr_120px_140px] gap-4 border-b border-sidebar-border/70 px-6 py-4 text-xs font-semibold uppercase tracking-[0.2em] text-muted-foreground">
                        <span>Name</span>
                        <span>Owner</span>
                        <span>Domain</span>
                        <span>Status</span>
                        <span>Created</span>
                    </div>
                    {chatbots.map((chatbot) => (
                        <Link
                            key={chatbot.id}
                            href={adminChatbotsShow(chatbot.id, {
                                query: { demo: 1, demo_role: 'admin' },
                            })}
                            className="grid grid-cols-[1.1fr_1fr_1.1fr_120px_140px] gap-4 border-b border-sidebar-border/50 px-6 py-4 text-sm last:border-b-0 hover:bg-background/60"
                        >
                            <span className="font-medium">{chatbot.name}</span>
                            <span>{chatbot.owner}</span>
                            <span className="text-muted-foreground">{chatbot.domain}</span>
                            <span className="capitalize">{chatbot.status}</span>
                            <span>{chatbot.created_at}</span>
                        </Link>
                    ))}
                </section>
            </div>
        </>
    );
}

AdminChatbotsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Chatbots',
            href: adminChatbotsIndex({
                query: { demo: 1, demo_role: 'admin' },
            }),
        },
    ],
};
