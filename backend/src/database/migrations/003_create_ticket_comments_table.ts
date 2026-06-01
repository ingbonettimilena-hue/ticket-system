import { Knex } from "knex";

export async function up(knex: Knex): Promise<void> {
  return knex.schema.createTable("comments", (table) => {
    table.increments("id").primary();
    table.text("message").notNullable();
    
    // Relación con el ticket al que pertenece el comentario
    table.integer("ticket_id").unsigned().notNullable();
    table.foreign("ticket_id").references("id").inTable("tickets").onDelete("CASCADE");

    // Relación con el usuario que escribió el comentario (puede ser el cliente o el agente)
    table.integer("user_id").unsigned().notNullable();
    table.foreign("user_id").references("id").inTable("users").onDelete("CASCADE");

    table.timestamps(true, true);
  });
}

export async function down(knex: Knex): Promise<void> {
  return knex.schema.dropTableIfExists("comments");
}