import { ArrowRight, Sparkles } from "lucide-react";
import Link from "next/link";
import { cn } from "@/lib/cn";
import type { Product } from "@/types/catalog";
import { ProductMiniCard } from "./ProductMiniCard";

export type ChatMessage = {
  id: string;
  role: "user" | "assistant";
  text: string;
  products: Product[];
  action?: { label: string; href: string };
};

type AssistantMessageProps = {
  message: ChatMessage;
};

export function AssistantMessage({ message }: AssistantMessageProps) {
  const isUser = message.role === "user";

  return (
    <li className={cn("flex animate-rise flex-col motion-reduce:animate-none", isUser ? "items-end" : "items-start")}>
      <div className={cn("flex max-w-[85%] items-end gap-6", isUser && "flex-row-reverse")}>
        {!isUser && (
          <span aria-hidden="true" className="flex size-26 shrink-0 items-center justify-center rounded-full bg-primary text-accent">
            <Sparkles strokeWidth={1.75} className="size-13" />
          </span>
        )}
        <p
          className={cn(
            "rounded-panel px-14 py-10 text-label",
            isUser ? "rounded-br-field bg-primary text-surface" : "rounded-bl-field bg-mist text-ink",
          )}
        >
          {message.text}
        </p>
      </div>
      {message.products.length > 0 && (
        <ul className="no-scrollbar mt-10 flex w-full gap-10 overflow-x-auto pl-32">
          {message.products.map((product) => (
            <ProductMiniCard key={product.id} product={product} />
          ))}
        </ul>
      )}
      {message.action && (
        <Link
          href={message.action.href}
          className="mt-8 ml-32 flex h-32 items-center gap-6 rounded-full bg-accent px-14 text-chip font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary active:scale-[.97]"
        >
          {message.action.label}
          <ArrowRight strokeWidth={2} aria-hidden="true" className="size-13" />
        </Link>
      )}
    </li>
  );
}

export function TypingIndicator() {
  return (
    <li aria-label="Assistant is typing" className="flex items-center gap-6">
      <span aria-hidden="true" className="flex size-26 items-center justify-center rounded-full bg-primary text-accent">
        <Sparkles strokeWidth={1.75} className="size-13" />
      </span>
      <span className="flex gap-4 rounded-panel rounded-bl-field bg-mist px-14 py-12">
        {[0, 150, 300].map((delay) => (
          <span
            key={delay}
            className="size-6 animate-bounce rounded-full bg-ink-muted motion-reduce:animate-none"
            style={{ animationDelay: `${delay}ms` }}
          />
        ))}
      </span>
    </li>
  );
}
