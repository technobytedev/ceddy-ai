import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { Eye } from 'lucide-react';
import { DemoRoleSwitcher } from '@/components/preview/demo-role-switcher';
import { PageHeader } from '@/components/preview/page-header';
import { edit as chatbotsEdit, preview as chatbotsPreview, show as chatbotsShow } from '@/routes/chatbots';
import type { ChatbotDetail } from '@/types/chatbots';

export default function ShowChatbot({ chatbot }: { chatbot: ChatbotDetail }) {
    setLayoutProps({
        breadcrumbs: [
            {
                title: 'Chatbot Details',
                href: chatbotsShow(chatbot.id),
            },
        ],
    });

    return (
        <>
            <Head title={chatbot.name} />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    eyebrow="Launch View"
                    title={chatbot.name}
                    description="Review the saved setup, copy the embed snippet, and jump into the widget preview before wiring the live runtime."
                    actions={
                        <div className="flex items-center gap-3">
                            <DemoRoleSwitcher />
                            <Link
                                href={chatbotsEdit(chatbot.id).url}
                                className="rounded-full border border-sidebar-border/70 px-4 py-2 text-sm font-medium text-foreground"
                            >
                                Edit chatbot
                            </Link>
                            <Link
                                href={chatbotsPreview(chatbot.id).url}
                                className="inline-flex items-center gap-2 rounded-full bg-foreground px-4 py-2 text-sm font-medium text-background"
                            >
                                <Eye className="size-4" />
                                Preview widget
                            </Link>
                        </div>
                    }
                />

                <div className="grid gap-6 xl:grid-cols-[0.9fr_1.1fr]">
                    <section className="space-y-6 rounded-[28px] border border-sidebar-border/70 bg-card p-6 shadow-sm">
                        <div className="space-y-4">
                            <Meta label="Domain" value={chatbot.domain} />
                            <Meta label="Status" value={chatbot.status} />
                            <Meta label="Tone" value={chatbot.tone} />
                            <Meta label="FAQs" value={`${chatbot.faq_count}`} />
                            <Meta label="Updated" value={chatbot.updated_at} />
                        </div>

                        <div className="rounded-[20px] border border-sidebar-border/70 bg-background/70 p-4">
                            <p className="text-xs font-semibold uppercase tracking-[0.22em] text-muted-foreground">
                                Welcome message
                            </p>
                            <p className="mt-2 text-sm leading-6 text-foreground">
                                {readableValue(chatbot.welcome_message)}
                            </p>
                        </div>

                        <div className="rounded-[20px] border border-sidebar-border/70 bg-background/70 p-4">
                            <p className="text-xs font-semibold uppercase tracking-[0.22em] text-muted-foreground">
                                Fallback message
                            </p>
                            <p className="mt-2 text-sm leading-6 text-foreground">
                                {readableValue(chatbot.fallback_message)}
                            </p>
                        </div>

                        <div className="rounded-[20px] border border-sidebar-border/70 bg-background/70 p-4">
                            <p className="text-xs font-semibold uppercase tracking-[0.22em] text-muted-foreground">
                                Instructions
                            </p>
                            <p className="mt-2 whitespace-pre-wrap text-sm leading-6 text-foreground">
                                {readableValue(chatbot.instructions)}
                            </p>
                        </div>

                        <div className="rounded-[20px] border border-sidebar-border/70 bg-background/70 p-4">
                            <p className="text-xs font-semibold uppercase tracking-[0.22em] text-muted-foreground">
                                Company context
                            </p>
                            <p className="mt-2 whitespace-pre-wrap text-sm leading-6 text-foreground">
                                {readableValue(chatbot.company_context)}
                            </p>
                        </div>
                    </section>

                    <div className="space-y-6">
                        <section className="rounded-[28px] border border-sidebar-border/70 bg-card p-6 shadow-sm">
                            <h2 className="text-lg font-semibold">Embed script</h2>
                            <p className="mt-2 text-sm text-muted-foreground">
                                This script stays tied to the chatbot record and its saved domain.
                            </p>
                            <pre className="mt-4 overflow-x-auto rounded-[20px] bg-neutral-950 p-4 text-sm leading-6 text-neutral-100">
                                <code>{chatbot.embed_script}</code>
                            </pre>
                        </section>

                        <section className="rounded-[28px] border border-sidebar-border/70 bg-card p-6 shadow-sm">
                            <h2 className="text-lg font-semibold">Saved FAQs</h2>
                            {chatbot.faqs.length === 0 ? (
                                <p className="mt-3 text-sm text-muted-foreground">
                                    No FAQ rows are saved for this chatbot yet.
                                </p>
                            ) : (
                                <div className="mt-4 space-y-4">
                                    {chatbot.faqs.map((faq) => (
                                        <div
                                            key={`${faq.question}-${faq.answer}`}
                                            className="rounded-[20px] border border-sidebar-border/70 bg-background/70 p-4"
                                        >
                                            <p className="font-medium text-foreground">
                                                {faq.question}
                                            </p>
                                            <p className="mt-2 text-sm leading-6 text-muted-foreground">
                                                {faq.answer}
                                            </p>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </section>
                    </div>
                </div>
            </div>
        </>
    );
}

function Meta({ label, value }: { label: string; value: string | null | undefined }) {
    return (
        <div className="rounded-[20px] border border-sidebar-border/70 bg-background/70 p-4">
            <p className="text-xs font-semibold uppercase tracking-[0.22em] text-muted-foreground">
                {label}
            </p>
            <p className="mt-2 text-sm text-foreground">{readableValue(value)}</p>
        </div>
    );
}

function readableValue(value: string | null | undefined) {
    return value && value.trim() !== '' ? value : 'Not set yet';
}
