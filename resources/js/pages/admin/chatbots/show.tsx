import { Head, setLayoutProps } from '@inertiajs/react';
import { DemoRoleSwitcher } from '@/components/preview/demo-role-switcher';
import { PageHeader } from '@/components/preview/page-header';
import { show as adminChatbotsShow } from '@/routes/admin/chatbots';

type AdminChatbotDetail = {
    id: string;
    name: string;
    owner: string;
    domain: string;
    status: string;
    faq_preview: Array<{ question: string; answer: string }>;
    instructions: string;
};

export default function AdminChatbotShow({
    chatbot,
}: {
    chatbot: AdminChatbotDetail;
}) {
    setLayoutProps({
        breadcrumbs: [
            {
                title: 'Chatbot Review',
                href: adminChatbotsShow(chatbot.id, {
                    query: { demo: 1, demo_role: 'admin' },
                }),
            },
        ],
    });

    return (
        <>
            <Head title={chatbot.name} />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    eyebrow="Admin Preview"
                    title={chatbot.name}
                    description="Preview the moderation and review surface for one chatbot, including ownership, instructions, and FAQ context."
                    actions={<DemoRoleSwitcher />}
                />
                <div className="grid gap-6 xl:grid-cols-[0.8fr_1.2fr]">
                    <section className="rounded-[28px] border border-sidebar-border/70 bg-card p-6 shadow-sm">
                        <div className="space-y-4">
                            <Meta label="Owner" value={chatbot.owner} />
                            <Meta label="Domain" value={chatbot.domain} />
                            <Meta label="Status" value={chatbot.status} />
                            <Meta label="Instructions" value={chatbot.instructions} />
                        </div>
                    </section>
                    <section className="rounded-[28px] border border-sidebar-border/70 bg-card p-6 shadow-sm">
                        <h2 className="text-lg font-semibold">FAQ preview</h2>
                        <div className="mt-4 space-y-4">
                            {chatbot.faq_preview.map((faq) => (
                                <div
                                    key={faq.question}
                                    className="rounded-[20px] border border-sidebar-border/70 bg-background/70 p-4"
                                >
                                    <p className="font-medium">{faq.question}</p>
                                    <p className="mt-2 text-sm leading-6 text-muted-foreground">
                                        {faq.answer}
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
            <p className="mt-2 text-sm leading-6">{value}</p>
        </div>
    );
}
