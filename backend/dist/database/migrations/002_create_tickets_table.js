"use strict";
Object.defineProperty(exports, "__esModule", { value: true });
exports.up = up;
exports.down = down;
async function up(knex) {
    return knex.schema.createTable("tickets", (table) => {
        table.increments("id").primary();
        table.string("title", 255).notNullable();
        table.text("description").notNullable();
        table.string("status", 50).defaultTo("open"); // open, in_progress, resolved, closed
        table.string("priority", 50).defaultTo("medium"); // low, medium, high, urgent
        // Relación con el usuario que creó el ticket (Clave foránea)
        table.integer("user_id").unsigned().notNullable();
        table.foreign("user_id").references("id").inTable("users").onDelete("CASCADE");
        table.timestamps(true, true);
    });
}
async function down(knex) {
    return knex.schema.dropTableIfExists("tickets");
}
//# sourceMappingURL=002_create_tickets_table.js.map