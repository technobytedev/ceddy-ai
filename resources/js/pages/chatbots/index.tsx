import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { DemoRoleSwitcher } from '@/components/preview/demo-role-switcher';
import { PageHeader } from '@/components/preview/page-header';
import { create as chatbotsCreate, edit as chatbotsEdit, index as chatbotsIndex, show as chatbotsShow } from '@/routes/chatbots';
import type { ChatbotListItem } from '@/types/chatbots';

export default function ChatbotsIndex({ chatbots }: { chatbots: ChatbotListItem[] }) {
    return (
        <>
            <Head title="My Chatbots" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    eyebrow="Workspace"
                    title="My chatbots"
                    description="Create, manage, and review each domain-bound chatbot from one customer workspace."
                    actions={
                        <div className="flex items-center gap-3">
                            <DemoRoleSwitcher />
                            <Link
                                href={chatbotsCreate().url}
                                className="inline-flex items-center gap-2 rounded-full bg-foreground px-4 py-2 text-sm font-medium text-background"
                            >
                                <Plus className="size-4" />
                                New chatbot
                            </Link>
                        </div>
                    }
                />

                {chatbots.length === 0 ? (
                    <section className="rounded-[28px] border border-dashed border-sidebar-border/70 bg-card p-10 text-center shadow-sm">
                        <p className="text-lg font-semibold text-foreground">
                            No chatbots yet
                        </p>
                        <p className="mt-2 text-sm text-muted-foreground">
                            Start with your first domain-specific assistant and save it as a draft.
                        </p>
                        <Link
                            href={chatbotsCreate().url}
                            className="mt-6 inline-flex items-center gap-2 rounded-full bg-foreground px-4 py-2 text-sm font-medium text-background"
                        >
                            <Plus className="size-4" />
                            Create chatbot
                        </Link>
                    </section>
                ) : (
                    <div className="grid gap-4">
                        {chatbots.map((chatbot) => (
                            <div
                                key={chatbot.id}
                                className="rounded-[28px] border border-sidebar-border/70 bg-card p-6 shadow-sm"
                            >
                                <div className="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                                    <div className="space-y-2">
                                        <div className="flex items-center gap-3">
                                            <h2 className="text-lg font-semibold">
                                                {chatbot.name}
                                            </h2>
                                            <span className="rounded-full bg-foreground/5 px-2.5 py-1 text-xs font-medium capitalize text-foreground">
                                                {chatbot.status}
                                            </span>
                                        </div>
                                        <p className="text-sm text-muted-foreground">
                                            {chatbot.domain}
                                        </p>
                                    </div>
                                    <div className="flex flex-wrap items-center gap-3 text-sm text-muted-foreground">
                                        <span>{chatbot.faq_count} FAQs</span>
                                        <span>Updated {chatbot.updated_at ?? 'just now'}</span>
                                        <Link
                                            href={chatbotsShow(chatbot.id).url}
                                            className="rounded-full border border-sidebar-border/70 px-3 py-1.5 font-medium text-foreground"
                                        >
                                            Details
                                        </Link>
                                        <Link
                                            href={chatbotsEdit(chatbot.id).url}
                                            className="rounded-full border border-sidebar-border/70 px-3 py-1.5 font-medium text-foreground"
                                        >
                                            Edit
                                        </Link>
                                    </div>
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

ChatbotsIndex.layout = {
    breadcrumbs: [
        {
            title: 'My Chatbots',
            href: chatbotsIndex(),
        },
    ],
};
