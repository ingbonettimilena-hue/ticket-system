import { Knex } from "knex";

export async function up(knex: Knex): Promise<void> {
  return knex.schema.createTable("email_accounts", (table) => {
    table.increments("id").primary();
    table.string("email", 255).notNullable().unique();
    table.string("protocol", 50).defaultTo("imap"); // imap o pop3
    table.string("host", 255).notNullable();       // ej: imap.gmail.com
    table.integer("port").notNullable();           // ej: 993
    table.string("user", 255).notNullable();
    table.string("password", 255).notNullable();   // Contraseña encriptada o de aplicación
    table.boolean("use_ssl").defaultTo(true);
    table.boolean("is_active").defaultTo(true);    // Para activar/desactivar la sincronización
    
    table.timestamps(true, true);
  });
}

export async function down(knex: Knex): Promise<void> {
  return knex.schema.dropTableIfExists("email_accounts");
}