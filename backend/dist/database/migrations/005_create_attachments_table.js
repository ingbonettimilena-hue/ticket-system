"use strict";
Object.defineProperty(exports, "__esModule", { value: true });
exports.up = up;
exports.down = down;
async function up(knex) {
    return knex.schema.createTable("attachments", (table) => {
        table.increments("id").primary();
        table.string("filename", 255).notNullable();
        table.string("file_url", 512).notNullable();
        table.string("mime_type", 100);
        table.integer("file_size").unsigned();
        table.integer("ticket_id").unsigned().notNullable();
        table.foreign("ticket_id").references("id").inTable("tickets").onDelete("CASCADE");
        table.timestamps(true, true);
    });
}
async function down(knex) {
    return knex.schema.dropTableIfExists("attachments");
}
//# sourceMappingURL=005_create_attachments_table.js.map