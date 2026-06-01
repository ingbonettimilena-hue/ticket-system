"use strict";
Object.defineProperty(exports, "__esModule", { value: true });
exports.up = up;
exports.down = down;
async function up(knex) {
    return knex.schema.createTable("ticket_logs", (table) => {
        table.increments("id").primary();
        table.string("action", 255).notNullable(); // ej: "Cambio de estado", "Asignación"
        table.text("note").nullable();
        table.integer("ticket_id").unsigned().notNullable();
        table.foreign("ticket_id").references("id").inTable("tickets").onDelete("CASCADE");
        table.integer("user_id").unsigned().nullable(); // Quién hizo el cambio
        table.foreign("user_id").references("id").inTable("users").onDelete("SET NULL");
        table.timestamps(true, true);
    });
}
async function down(knex) {
    return knex.schema.dropTableIfExists("ticket_logs");
}
//# sourceMappingURL=004_create_ticket_history_table.js.map