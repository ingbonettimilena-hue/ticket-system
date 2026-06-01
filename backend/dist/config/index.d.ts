export declare const config: {
    nodeEnv: string;
    port: number;
    apiVersion: string;
    database: {
        host: string;
        port: number;
        name: string;
        user: string;
        password: string;
        poolMin: number;
        poolMax: number;
    };
    redis: {
        host: string;
        port: number;
        password: string;
        db: number;
    };
    jwt: {
        secret: string;
        refreshSecret: string;
        expiresIn: string;
        refreshExpiresIn: string;
    };
    email: {
        protocol: string;
        host: string;
        port: number;
        user: string;
        password: string;
        useSsl: boolean;
        pollInterval: number;
    };
    smtp: {
        host: string;
        port: number;
        user: string;
        password: string;
        fromName: string;
        fromEmail: string;
    };
    aws: {
        accessKeyId: string;
        secretAccessKey: string;
        region: string;
        s3Bucket: string;
    };
    rateLimit: {
        windowMs: number;
        maxRequests: number;
    };
    cors: {
        origin: string;
    };
    logging: {
        level: string;
        filePath: string;
    };
    security: {
        bcryptRounds: number;
        maxFileSize: number;
        allowedFileTypes: string[];
    };
    socketIo: {
        corsOrigin: string;
    };
    ticket: {
        numberPrefix: string;
        autoCloseDays: number;
    };
};
export default config;
//# sourceMappingURL=index.d.ts.map