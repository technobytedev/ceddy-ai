import type { FormEvent } from 'react';
import { Head, Link, setLayoutProps, useForm } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import { DemoRoleSwitcher } from '@/components/preview/demo-role-switcher';
import { PageHeader } from '@/components/preview/page-header';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit as chatbotsEdit, show as chatbotsShow, update as chatbotsUpdate } from '@/routes/chatbots';
import type { ChatbotFormData } from '@/types/chatbots';

export default function EditChatbot({ chatbot }: { chatbot: ChatbotFormData & { id: number } }) {
    const form = useForm(chatbot);

    setLayoutProps({
        breadcrumbs: [
            {
                title: 'Edit Chatbot',
                href: chatbotsEdit(chatbot.id),
            },
        ],
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.put(chatbotsUpdate(chatbot.id).url);
    };

    const addFaq = () => {
        form.setData('faqs', [...form.data.faqs, { question: '', answer: '' }]);
    };

    const updateFaq = (index: number, key: 'question' | 'answer', value: string) => {
        form.setData(
            'faqs',
            form.data.faqs.map((faq, faqIndex) =>
                faqIndex === index ? { ...faq, [key]: value } : faq,
            ),
        );
    };

    const removeFaq = (index: number) => {
        form.setData(
            'faqs',
            form.data.faqs.filter((_, faqIndex) => faqIndex !== index),
        );
    };

    return (
        <>
            <Head title={`Edit ${chatbot.name}`} />
            <form onSubmit={submit} className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    eyebrow="Management View"
                    title={`Edit ${chatbot.name}`}
                    description="Update the messaging, knowledge, and active status for this domain-bound chatbot."
                    actions={
                        <div className="flex items-center gap-3">
                            <DemoRoleSwitcher />
                            <Button type="button" variant="outline" asChild>
                                <Link href={chatbotsShow(chatbot.id).url}>View details</Link>
                            </Button>
                        </div>
                    }
                />

                <div className="grid gap-6 xl:grid-cols-[1.2fr_0.8fr]">
                    <section className="rounded-[28px] border border-sidebar-border/70 bg-card p-6 shadow-sm">
                        <div className="grid gap-5 md:grid-cols-2">
                            <TextField
                                id="name"
                                label="Chatbot name"
                                value={form.data.name}
                                error={form.errors.name}
                                onChange={(value) => form.setData('name', value)}
                            />
                            <TextField
                                id="domain"
                                label="Domain"
                                value={form.data.domain}
                                error={form.errors.domain}
                                onChange={(value) => form.setData('domain', value)}
                            />
                            <div className="rounded-[20px] border border-sidebar-border/70 bg-background/70 p-4 md:col-span-2">
                                <div className="flex items-start gap-3">
                                    <Checkbox
                                        id="is_active"
                                        checked={form.data.is_active === true}
                                        onCheckedChange={(checked) => form.setData('is_active', checked === true)}
                                        className="mt-1"
                                    />
                                    <div>
                                        <Label htmlFor="is_active">Active chatbot</Label>
                                        <p className="mt-2 text-sm leading-6 text-muted-foreground">
                                            Turn this on when the domain setup and messaging are ready for use.
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <TextAreaField
                                id="welcome_message"
                                label="Welcome message"
                                value={form.data.welcome_message}
                                error={form.errors.welcome_message}
                                onChange={(value) => form.setData('welcome_message', value)}
                                className="md:col-span-2"
                            />
                            <TextAreaField
                                id="fallback_message"
                                label="Fallback message"
                                value={form.data.fallback_message}
                                error={form.errors.fallback_message}
                                onChange={(value) => form.setData('fallback_message', value)}
                                className="md:col-span-2"
                            />
                            <TextField
                                id="tone"
                                label="Tone / persona"
                                value={form.data.tone}
                                error={form.errors.tone}
                                onChange={(value) => form.setData('tone', value)}
                            />
                            <TextAreaField
                                id="instructions"
                                label="Instructions"
                                value={form.data.instructions}
                                error={form.errors.instructions}
                                onChange={(value) => form.setData('instructions', value)}
                                className="md:col-span-2"
                            />
                            <TextAreaField
                                id="company_context"
                                label="Company context"
                                value={form.data.company_context}
                                error={form.errors.company_context}
                                onChange={(value) => form.setData('company_context', value)}
                                className="md:col-span-2"
                                rows={7}
                            />
                        </div>
                    </section>

                    <section className="rounded-[28px] border border-sidebar-border/70 bg-card p-6 shadow-sm">
                        <div className="flex items-center justify-between gap-3">
                            <div>
                                <h2 className="text-lg font-semibold">FAQs</h2>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    Saving replaces the current FAQ list with the rows below.
                                </p>
                            </div>
                            <Button type="button" variant="outline" size="sm" onClick={addFaq}>
                                <Plus className="size-4" />
                                Add FAQ
                            </Button>
                        </div>

                        <div className="mt-4 space-y-4">
                            {form.data.faqs.map((faq, index) => (
                                <div
                                    key={`${index}-${faq.question}`}
                                    className="rounded-[20px] border border-sidebar-border/70 bg-background/70 p-4"
                                >
                                    <div className="flex items-start justify-between gap-3">
                                        <p className="text-sm font-semibold text-foreground">
                                            FAQ {index + 1}
                                        </p>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            onClick={() => removeFaq(index)}
                                            disabled={form.data.faqs.length === 1}
                                        >
                                            <Trash2 className="size-4" />
                                        </Button>
                                    </div>
                                    <div className="mt-4 space-y-4">
                                        <TextField
                                            id={`faq-question-${index}`}
                                            label="Question"
                                            value={faq.question}
                                            error={form.errors[`faqs.${index}.question`]}
                                            onChange={(value) => updateFaq(index, 'question', value)}
                                        />
                                        <TextAreaField
                                            id={`faq-answer-${index}`}
                                            label="Answer"
                                            value={faq.answer}
                                            error={form.errors[`faqs.${index}.answer`]}
                                            onChange={(value) => updateFaq(index, 'answer', value)}
                                        />
                                    </div>
                                </div>
                            ))}
                        </div>
                    </section>
                </div>

                <div className="flex items-center justify-between gap-3">
                    <p className="text-sm text-muted-foreground">
                        Status is currently <span className="font-medium capitalize text-foreground">{form.data.is_active ? 'active' : 'draft'}</span>.
                    </p>
                    <Button type="submit" disabled={form.processing}>
                        Save changes
                    </Button>
                </div>
            </form>
        </>
    );
}

function TextField({
    id,
    label,
    value,
    error,
    onChange,
    className = '',
}: {
    id: string;
    label: string;
    value: string;
    error?: string;
    onChange: (value: string) => void;
    className?: string;
}) {
    return (
        <div className={className}>
            <Label htmlFor={id}>{label}</Label>
            <Input
                id={id}
                value={value}
                onChange={(event) => onChange(event.target.value)}
                className="mt-2 h-11 rounded-[20px] border-sidebar-border/70 bg-background/70"
            />
            <ErrorText message={error} />
        </div>
    );
}

function TextAreaField({
    id,
    label,
    value,
    error,
    onChange,
    className = '',
    rows = 4,
}: {
    id: string;
    label: string;
    value: string;
    error?: string;
    onChange: (value: string) => void;
    className?: string;
    rows?: number;
}) {
    return (
        <div className={className}>
            <Label htmlFor={id}>{label}</Label>
            <textarea
                id={id}
                rows={rows}
                value={value}
                onChange={(event) => onChange(event.target.value)}
                className="mt-2 flex w-full rounded-[20px] border border-sidebar-border/70 bg-background/70 px-4 py-3 text-sm text-foreground outline-none transition focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/30"
            />
            <ErrorText message={error} />
        </div>
    );
}

function ErrorText({ message }: { message?: string }) {
    if (!message) {
        return null;
    }

    return <p className="mt-2 text-sm text-destructive">{message}</p>;
}
