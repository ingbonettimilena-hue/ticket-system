export declare enum UserRole {
    ADMIN = "admin",
    MANAGER = "manager",
    AGENT = "agent",
    CUSTOMER = "customer"
}
export interface User {
    id: string;
    email: string;
    password_hash: string;
    first_name: string;
    last_name: string;
    role: UserRole;
    department?: string;
    is_active: boolean;
    last_login?: Date;
    created_at: Date;
    updated_at: Date;
}
export interface UserCreateInput {
    email: string;
    password: string;
    first_name: string;
    last_name: string;
    role: UserRole;
    department?: string;
}
export interface UserUpdateInput {
    email?: string;
    first_name?: string;
    last_name?: string;
    role?: UserRole;
    department?: string;
    is_active?: boolean;
}
export declare enum TicketStatus {
    NEW = "new",
    ASSIGNED = "assigned",
    IN_PROGRESS = "in_progress",
    RESOLVED = "resolved",
    CLOSED = "closed"
}
export declare enum TicketPriority {
    LOW = "low",
    MEDIUM = "medium",
    HIGH = "high",
    URGENT = "urgent"
}
export interface Ticket {
    id: string;
    ticket_number: string;
    subject: string;
    description?: string;
    status: TicketStatus;
    priority: TicketPriority;
    category?: string;
    requester_id?: string;
    requester_email: string;
    assigned_to?: string;
    assigned_team?: string;
    email_message_id?: string;
    email_thread_id?: string;
    metadata?: Record<string, any>;
    due_date?: Date;
    resolved_at?: Date;
    closed_at?: Date;
    created_at: Date;
    updated_at: Date;
}
export interface TicketCreateInput {
    subject: string;
    description?: string;
    priority: TicketPriority;
    category?: string;
    requester_email: string;
    requester_id?: string;
    assigned_to?: string;
    email_message_id?: string;
    email_thread_id?: string;
    metadata?: Record<string, any>;
}
export interface TicketUpdateInput {
    subject?: string;
    description?: string;
    status?: TicketStatus;
    priority?: TicketPriority;
    category?: string;
    assigned_to?: string;
    assigned_team?: string;
    due_date?: Date;
}
export interface TicketFilters {
    status?: TicketStatus | TicketStatus[];
    priority?: TicketPriority | TicketPriority[];
    category?: string;
    assigned_to?: string;
    requester_id?: string;
    search?: string;
    date_from?: Date;
    date_to?: Date;
}
export declare enum CommentType {
    COMMENT = "comment",
    EMAIL_REPLY = "email_reply",
    INTERNAL_NOTE = "internal_note"
}
export interface TicketComment {
    id: string;
    ticket_id: string;
    user_id?: string;
    comment_type: CommentType;
    content: string;
    is_public: boolean;
    email_message_id?: string;
    attachments?: AttachmentMetadata[];
    created_at: Date;
    updated_at: Date;
}
export interface CommentCreateInput {
    ticket_id: string;
    user_id?: string;
    comment_type: CommentType;
    content: string;
    is_public: boolean;
    email_message_id?: string;
}
export interface TicketHistory {
    id: string;
    ticket_id: string;
    user_id?: string;
    action: string;
    field_name?: string;
    old_value?: string;
    new_value?: string;
    metadata?: Record<string, any>;
    created_at: Date;
}
export interface HistoryCreateInput {
    ticket_id: string;
    user_id?: string;
    action: string;
    field_name?: string;
    old_value?: string;
    new_value?: string;
    metadata?: Record<string, any>;
}
export interface Attachment {
    id: string;
    ticket_id?: string;
    comment_id?: string;
    filename: string;
    original_filename: string;
    file_size: number;
    mime_type: string;
    storage_path: string;
    uploaded_by?: string;
    created_at: Date;
}
export interface AttachmentMetadata {
    filename: string;
    size: number;
    mime_type: string;
    url?: string;
}
export interface EmailAccount {
    id: string;
    name: string;
    email_address: string;
    protocol: 'imap' | 'pop3';
    host: string;
    port: number;
    username: string;
    password_encrypted: string;
    use_ssl: boolean;
    is_active: boolean;
    last_checked?: Date;
    default_category?: string;
    default_priority?: TicketPriority;
    created_at: Date;
    updated_at: Date;
}
export interface EmailAccountCreateInput {
    name: string;
    email_address: string;
    protocol: 'imap' | 'pop3';
    host: string;
    port: number;
    username: string;
    password: string;
    use_ssl: boolean;
    default_category?: string;
    default_priority?: TicketPriority;
}
export interface AuthTokens {
    accessToken: string;
    refreshToken: string;
}
export interface TokenPayload {
    userId: string;
    email: string;
    role: UserRole;
}
export interface LoginInput {
    email: string;
    password: string;
}
export interface RegisterInput {
    email: string;
    password: string;
    first_name: string;
    last_name: string;
}
export interface ApiResponse<T = any> {
    success: boolean;
    data?: T;
    message?: string;
    error?: string;
}
export interface PaginatedResponse<T> {
    data: T[];
    pagination: {
        page: number;
        limit: number;
        total: number;
        totalPages: number;
    };
}
export interface PaginationParams {
    page?: number;
    limit?: number;
    sortBy?: string;
    sortOrder?: 'asc' | 'desc';
}
export interface ParsedEmail {
    from: string;
    to: string[];
    subject: string;
    body: string;
    html?: string;
    messageId: string;
    inReplyTo?: string;
    references?: string[];
    date: Date;
    attachments: EmailAttachment[];
}
export interface EmailAttachment {
    filename: string;
    content: Buffer;
    contentType: string;
    size: number;
}
export interface SocketEvent {
    event: string;
    data: any;
}
export declare enum SocketEvents {
    TICKET_CREATED = "ticket:created",
    TICKET_UPDATED = "ticket:updated",
    TICKET_ASSIGNED = "ticket:assigned",
    TICKET_STATUS_CHANGED = "ticket:status_changed",
    COMMENT_ADDED = "ticket:comment",
    SUBSCRIBE_TICKET = "subscribe:ticket",
    UNSUBSCRIBE_TICKET = "unsubscribe:ticket"
}
export interface DashboardMetrics {
    totalTickets: number;
    newTickets: number;
    assignedTickets: number;
    inProgressTickets: number;
    resolvedTickets: number;
    closedTickets: number;
    averageResponseTime: number;
    averageResolutionTime: number;
    ticketsByPriority: Record<TicketPriority, number>;
    ticketsByCategory: Record<string, number>;
}
export interface AgentPerformance {
    agentId: string;
    agentName: string;
    totalTickets: number;
    resolvedTickets: number;
    averageResolutionTime: number;
    customerSatisfaction?: number;
}
export declare class AppError extends Error {
    statusCode: number;
    message: string;
    isOperational: boolean;
    constructor(statusCode: number, message: string, isOperational?: boolean);
}
export declare class ValidationError extends AppError {
    constructor(message: string);
}
export declare class UnauthorizedError extends AppError {
    constructor(message?: string);
}
export declare class ForbiddenError extends AppError {
    constructor(message?: string);
}
export declare class NotFoundError extends AppError {
    constructor(message?: string);
}
//# sourceMappingURL=index.d.ts.map