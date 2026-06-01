import { Knex } from "knex";

export async function up(knex: Knex): Promise<void> {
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

export async function down(knex: Knex): Promise<void> {
  return knex.schema.dropTableIfExists("ticket_logs");
}