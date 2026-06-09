export type ChatbotFaqInput = {
    question: string;
    answer: string;
};

export type ChatbotFormData = {
    id?: number;
    name: string;
    domain: string;
    welcome_message: string;
    fallback_message: string;
    tone: string;
    instructions: string;
    company_context: string;
    is_active?: boolean;
    status?: 'draft' | 'active';
    faqs: ChatbotFaqInput[];
};

export type ChatbotListItem = {
    id: number;
    name: string;
    slug: string;
    domain: string;
    status: 'draft' | 'active';
    faq_count: number;
    updated_at: string | null;
};

export type ChatbotDetail = ChatbotFormData & {
    id: number;
    slug: string;
    status: 'draft' | 'active';
    embed_script: string;
    faq_count: number;
    updated_at: string | null;
};
