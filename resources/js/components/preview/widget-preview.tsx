import { MessageSquareText, SendHorizonal } from 'lucide-react';

type WidgetPreviewProps = {
    greeting: string;
    suggestions: string[];
    messages: Array<{ role: 'assistant' | 'user'; content: string }>;
    chatbot: {
        name: string;
        domain: string;
        theme_color: string;
    };
};

export function WidgetPreview({
    greeting,
    suggestions,
    messages,
    chatbot,
}: WidgetPreviewProps) {
    return (
        <div className="relative min-h-[520px] rounded-[32px] border border-sidebar-border/70 bg-gradient-to-br from-zinc-50 via-white to-zinc-100 p-6 shadow-sm dark:from-zinc-950 dark:via-zinc-900 dark:to-zinc-950">
            <div className="absolute right-6 bottom-6 inline-flex items-center gap-2 rounded-full px-4 py-3 text-sm font-medium text-white shadow-lg" style={{ backgroundColor: chatbot.theme_color }}>
                <MessageSquareText className="size-4" />
                {chatbot.name}
            </div>

            <div className="ml-auto flex h-[420px] w-full max-w-sm flex-col overflow-hidden rounded-[28px] border border-sidebar-border/70 bg-card shadow-xl">
                <div className="px-5 py-4 text-white" style={{ backgroundColor: chatbot.theme_color }}>
                    <p className="font-semibold">{chatbot.name}</p>
                    <p className="text-xs text-white/80">{chatbot.domain}</p>
                </div>
                <div className="flex-1 space-y-4 overflow-y-auto bg-background/70 px-4 py-4">
                    <div className="rounded-[18px] bg-foreground/5 px-4 py-3 text-sm leading-6 text-foreground">
                        {greeting}
                    </div>
                    {messages.map((message, index) => (
                        <div
                            key={`${message.role}-${index}`}
                            className={`max-w-[88%] rounded-[18px] px-4 py-3 text-sm leading-6 ${
                                message.role === 'assistant'
                                    ? 'bg-foreground/5 text-foreground'
                                    : 'ml-auto bg-foreground text-background'
                            }`}
                        >
                            {message.content}
                        </div>
                    ))}
                </div>
                <div className="border-t border-sidebar-border/70 bg-card px-4 py-4">
                    <div className="mb-3 flex flex-wrap gap-2">
                        {suggestions.map((suggestion) => (
                            <span
                                key={suggestion}
                                className="rounded-full border border-sidebar-border/70 bg-background px-3 py-1.5 text-xs text-muted-foreground"
                            >
                                {suggestion}
                            </span>
                        ))}
                    </div>
                    <div className="flex items-center gap-2 rounded-full border border-sidebar-border/70 bg-background px-4 py-3 text-sm text-muted-foreground">
                        Ask the assistant a question
                        <SendHorizonal className="ml-auto size-4" />
                    </div>
                </div>
            </div>
        </div>
    );
}
