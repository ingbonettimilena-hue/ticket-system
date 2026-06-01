"use strict";
Object.defineProperty(exports, "__esModule", { value: true });
exports.NotFoundError = exports.ForbiddenError = exports.UnauthorizedError = exports.ValidationError = exports.AppError = exports.SocketEvents = exports.CommentType = exports.TicketPriority = exports.TicketStatus = exports.UserRole = void 0;
// User Types
var UserRole;
(function (UserRole) {
    UserRole["ADMIN"] = "admin";
    UserRole["MANAGER"] = "manager";
    UserRole["AGENT"] = "agent";
    UserRole["CUSTOMER"] = "customer";
})(UserRole || (exports.UserRole = UserRole = {}));
// Ticket Types
var TicketStatus;
(function (TicketStatus) {
    TicketStatus["NEW"] = "new";
    TicketStatus["ASSIGNED"] = "assigned";
    TicketStatus["IN_PROGRESS"] = "in_progress";
    TicketStatus["RESOLVED"] = "resolved";
    TicketStatus["CLOSED"] = "closed";
})(TicketStatus || (exports.TicketStatus = TicketStatus = {}));
var TicketPriority;
(function (TicketPriority) {
    TicketPriority["LOW"] = "low";
    TicketPriority["MEDIUM"] = "medium";
    TicketPriority["HIGH"] = "high";
    TicketPriority["URGENT"] = "urgent";
})(TicketPriority || (exports.TicketPriority = TicketPriority = {}));
// Comment Types
var CommentType;
(function (CommentType) {
    CommentType["COMMENT"] = "comment";
    CommentType["EMAIL_REPLY"] = "email_reply";
    CommentType["INTERNAL_NOTE"] = "internal_note";
})(CommentType || (exports.CommentType = CommentType = {}));
var SocketEvents;
(function (SocketEvents) {
    SocketEvents["TICKET_CREATED"] = "ticket:created";
    SocketEvents["TICKET_UPDATED"] = "ticket:updated";
    SocketEvents["TICKET_ASSIGNED"] = "ticket:assigned";
    SocketEvents["TICKET_STATUS_CHANGED"] = "ticket:status_changed";
    SocketEvents["COMMENT_ADDED"] = "ticket:comment";
    SocketEvents["SUBSCRIBE_TICKET"] = "subscribe:ticket";
    SocketEvents["UNSUBSCRIBE_TICKET"] = "unsubscribe:ticket";
})(SocketEvents || (exports.SocketEvents = SocketEvents = {}));
// Error Types
class AppError extends Error {
    constructor(statusCode, message, isOperational = true) {
        super(message);
        this.statusCode = statusCode;
        this.message = message;
        this.isOperational = isOperational;
        Object.setPrototypeOf(this, AppError.prototype);
    }
}
exports.AppError = AppError;
class ValidationError extends AppError {
    constructor(message) {
        super(400, message);
    }
}
exports.ValidationError = ValidationError;
class UnauthorizedError extends AppError {
    constructor(message = 'Unauthorized') {
        super(401, message);
    }
}
exports.UnauthorizedError = UnauthorizedError;
class ForbiddenError extends AppError {
    constructor(message = 'Forbidden') {
        super(403, message);
    }
}
exports.ForbiddenError = ForbiddenError;
class NotFoundError extends AppError {
    constructor(message = 'Resource not found') {
        super(404, message);
    }
}
exports.NotFoundError = NotFoundError;
// Made with Bob
//# sourceMappingURL=index.js.map