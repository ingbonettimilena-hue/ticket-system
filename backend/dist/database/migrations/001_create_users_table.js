"use strict";
Object.defineProperty(exports, "__esModule", { value: true });
exports.up = up;
exports.down = down;
async function up(knex) {
    return knex.schema.createTable("users", (table) => {
        table.increments("id").primary();
        table.string("name", 255).notNullable();
        table.string("email", 255).notNullable().unique();
        table.string("password", 255).notNullable();
        table.string("role", 50).defaultTo("user"); // user, admin, agent
        table.timestamps(true, true); // Crea created_at y updated_at automáticamente
    });
}
async function down(knex) {
    return knex.schema.dropTableIfExists("users");
}
//# sourceMappingURL=001_create_users_table.js.map