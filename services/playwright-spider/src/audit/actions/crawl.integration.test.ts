import fs from "node:fs/promises";
import http from "node:http";
import type { AddressInfo } from "node:net";
import os from "node:os";
import path from "node:path";
import { afterAll, beforeAll, describe, expect, it } from "vitest";
import type { AuditOptions } from "@equalsite/types";
import AuditEntity from "../entities/audit";
import type { AuditRepository } from "../repositories/auditRepository";
import type { EventPublisher } from "../repositories/eventPublisher";
import Status from "../value/status";
import { createRunAuditAction } from "./runAudit";

/** Runs a real crawl, with real Chromium, against servers on this machine. */
describe("crawling", () => {
    let site: http.Server;
    let port: number;
    let closedPort: number;
    let workDir: string;

    const listen = (server: http.Server) =>
        new Promise<number>((resolve) => {
            server.listen(0, "127.0.0.1", () => resolve((server.address() as AddressInfo).port));
        });

    beforeAll(async () => {
        workDir = await fs.mkdtemp(path.join(os.tmpdir(), "equalsite-crawl-"));
        site = http.createServer((_request, response) => {
            response.setHeader("content-type", "text/html");
            response.end('<html lang="en"><title>t</title><a href="/">home</a><a href="/about">about</a></html>');
        });
        port = await listen(site);

        const unused = http.createServer();
        closedPort = await listen(unused);
        await new Promise((resolve) => unused.close(resolve));
    });

    afterAll(async () => {
        await new Promise((resolve) => site.close(resolve));
        await fs.rm(workDir, { recursive: true, force: true });
    });

    const crawl = async (id: string, url: string) => {
        const events: { type: string; payload: Record<string, unknown> }[] = [];
        const options: AuditOptions = { maxPages: 10, enqueueLinks: true, enqueueStrategy: "same-hostname" };
        const audit = new AuditEntity({ id, urls: [url], status: Status.waiting(), createdAt: Date.now(), options });
        const repository = {
            find: () => Promise.resolve(audit),
            findOrFail: () => Promise.resolve(audit),
            save: () => Promise.resolve(),
            delete: () => Promise.resolve(),
        } as unknown as AuditRepository;
        const publish: EventPublisher = (event) => {
            events.push(event as unknown as (typeof events)[number]);

            return Promise.resolve();
        };

        await createRunAuditAction(repository, publish, {
            artifactDirectory: path.join(workDir, "scratch"),
            storage: { driver: "local", localPath: path.join(workDir, "artifacts") } as never,
        }).run(id);

        return events;
    };

    const ofType = (events: Awaited<ReturnType<typeof crawl>>, type: string) =>
        events.filter((event) => event.type === type).map((event) => event.payload);

    it("reports an unreachable http site as failed instead of auditing an error page", async () => {
        const events = await crawl("unreachable", `http://127.0.0.1:${closedPort}/`);

        expect(ofType(events, "audit.page.completed")).toEqual([]);
        expect(ofType(events, "audit.page.failed")).toMatchObject([{ errorCode: "connection_failed" }]);
        expect(ofType(events, "audit.completed")).toEqual([]);
        expect(ofType(events, "audit.failed")).toMatchObject([{ errorCode: "connection_failed" }]);
    }, 60_000);

    it("scans the start page only once when other pages link back to it", async () => {
        const events = await crawl("start-page", `http://127.0.0.1:${port}/`);

        expect(ofType(events, "audit.page.completed").map((page) => page.pageUrl).sort()).toEqual([
            `http://127.0.0.1:${port}/`,
            `http://127.0.0.1:${port}/about`,
        ]);
    }, 60_000);
});
