import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { ArrowLeft, Code2 } from 'lucide-react';
import { DemoRoleSwitcher } from '@/components/preview/demo-role-switcher';
import { PageHeader } from '@/components/preview/page-header';
import { WidgetPreview } from '@/components/preview/widget-preview';
import { preview as chatbotsPreview, show as chatbotsShow } from '@/routes/chatbots';

type WidgetPreviewPageProps = {
    preview: {
        chatbot: {
            id: number | string;
            name: string;
            domain: string;
            theme_color: string;
        };
        greeting: string;
        suggestions: string[];
        messages: Array<{ role: 'assistant' | 'user'; content: string }>;
    };
};

export default function ChatbotPreviewPage({ preview }: WidgetPreviewPageProps) {
    setLayoutProps({
        breadcrumbs: [
            {
                title: 'Widget Preview',
                href: chatbotsPreview(preview.chatbot.id),
            },
        ],
    });

    return (
        <>
            <Head title={`${preview.chatbot.name} Preview`} />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    eyebrow="Widget Preview"
                    title={`Preview ${preview.chatbot.name}`}
                    description="This page simulates how the assistant can appear on a customer's website before the public script runtime is connected."
                    actions={
                        <div className="flex items-center gap-3">
                            <DemoRoleSwitcher />
                            <Link
                                href={chatbotsShow(preview.chatbot.id).url}
                                className="inline-flex items-center gap-2 rounded-full border border-sidebar-border/70 px-4 py-2 text-sm font-medium text-foreground"
                            >
                                <ArrowLeft className="size-4" />
                                Back to details
                            </Link>
                        </div>
                    }
                />

                <div className="grid gap-6 xl:grid-cols-[1.05fr_0.95fr]">
                    <WidgetPreview {...preview} />
                    <section className="rounded-[28px] border border-sidebar-border/70 bg-card p-6 shadow-sm">
                        <h2 className="text-lg font-semibold">Embed guidance</h2>
                        <p className="mt-2 text-sm leading-6 text-muted-foreground">
                            In the live product, this page will sit right beside
                            the final embed script and domain validation flow.
                        </p>
                        <div className="mt-6 rounded-[22px] border border-sidebar-border/70 bg-background/70 p-5">
                            <div className="flex items-center gap-3">
                                <Code2 className="size-5" />
                                <p className="font-medium">Preview checklist</p>
                            </div>
                            <ul className="mt-4 space-y-3 text-sm leading-6 text-muted-foreground">
                                <li>Confirm greeting tone and first impression.</li>
                                <li>Review suggested prompts and CTA language.</li>
                                <li>Check the widget density on desktop and mobile.</li>
                                <li>Validate the domain copy before publishing.</li>
                            </ul>
                        </div>
                    </section>
                </div>
            </div>
        </>
    );
}
