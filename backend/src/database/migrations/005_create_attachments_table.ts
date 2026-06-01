import { Knex } from "knex";

export async function up(knex: Knex): Promise<void> {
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

export async function down(knex: Knex): Promise<void> {
  return knex.schema.dropTableIfExists("attachments");
}