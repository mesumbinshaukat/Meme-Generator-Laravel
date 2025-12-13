import React from 'react';
import { Container, Title, Text, Stack, Paper, Code, Badge, Group, Button, Divider, SimpleGrid } from '@mantine/core';
import { ArrowLeft, Server, Terminal } from 'lucide-react';
import { useNavigate } from 'react-router-dom';

const Endpoint = ({ method, path, description, params = [], response }) => (
    <Paper p="xl" radius="lg" className="glass-panel" withBorder style={{ borderColor: 'rgba(255,255,255,0.1)' }}>
        <Stack gap="md">
            <Group>
                <Badge 
                    size="lg" 
                    variant="gradient" 
                    gradient={
                        method === 'GET' ? { from: 'blue', to: 'cyan' } : 
                        method === 'POST' ? { from: 'violet', to: 'grape' } : 
                        { from: 'gray', to: 'gray' }
                    }
                >
                    {method}
                </Badge>
                <Code style={{ fontSize: '1.1rem', background: 'transparent', color: 'white' }}>{path}</Code>
            </Group>
            
            <Text c="white" opacity={0.9}>{description}</Text>

            {params.length > 0 && (
                <>
                    <Text size="sm" fw={700} c="dimmed" tt="uppercase">Parameters</Text>
                    <SimpleGrid cols={{ base: 1, sm: 2 }} spacing="sm">
                        {params.map(p => (
                            <Group key={p.name} gap="xs">
                                <Code color="gray">{p.name}</Code>
                                <Text size="sm" c="dimmed">{p.desc}</Text>
                                {p.required && <Badge size="xs" color="red" variant="outline">Required</Badge>}
                            </Group>
                        ))}
                    </SimpleGrid>
                </>
            )}

            <Divider color="rgba(255,255,255,0.1)" />

            <Text size="sm" fw={700} c="dimmed" tt="uppercase">Response Example</Text>
            <Paper p="md" radius="md" style={{ background: '#0d1117' }}>
                <Code block style={{ background: 'transparent', color: '#e6edf3' }}>
                    {JSON.stringify(response, null, 2)}
                </Code>
            </Paper>
        </Stack>
    </Paper>
);

const ApiDocs = () => {
    const navigate = useNavigate();

    return (
        <div className="gradient-backdrop">
            <Container size="xl" py="xl">
                <Button 
                    variant="subtle" 
                    color="gray" 
                    mb="xl" 
                    leftSection={<ArrowLeft size={16} />} 
                    onClick={() => navigate('/')}
                >
                    Back to Generator
                </Button>

                <Stack gap="xl">
                    <div className="hero-panel" style={{ padding: '3rem' }}>
                        <Group justify="space-between" align="flex-start">
                            <Stack gap="sm">
                                <Group>
                                    <Server size={32} color="white" />
                                    <Title order={1} c="white">API Documentation</Title>
                                </Group>
                                <Text size="lg" c="dimmed" maw={600}>
                                    Build on top of the Evo Meme Lab engine. Access our generation, evolution, and stats endpoints securely.
                                </Text>
                            </Stack>
                            <Terminal size={120} color="rgba(255,255,255,0.05)" />
                        </Group>
                    </div>

                    <Endpoint 
                        method="POST"
                        path="/api/memes/generate"
                        description="Generate a new meme caption (and optionally an image) based on a text prompt."
                        params={[
                            { name: 'prompt', desc: 'Context or topic', required: true },
                            { name: 'tone', desc: 'funny, sarcastic, dark...', required: true },
                            { name: 'language', desc: 'en, es, fr...', required: false },
                            { name: 'templateId', desc: 'Specific template ID', required: false },
                        ]}
                        response={{
                            success: true,
                            meme: {
                                id: "uuid",
                                caption: "When production breaks on Friday",
                                imageUrl: "https://...",
                                templateName: "Disaster Girl"
                            }
                        }}
                    />

                    <Endpoint 
                        method="GET"
                        path="/api/memes/stats"
                        description="Retrieve real-time platform statistics."
                        response={{
                            memes_authored: 1024,
                            mutations_count: 512,
                            latency: 1450
                        }}
                    />

                    <Endpoint 
                        method="POST"
                        path="/api/memes/evolve"
                        description="Create variations of an existing meme using AI mutations."
                        params={[
                            { name: 'memeId', desc: 'Parent meme ID', required: true },
                            { name: 'mutationType', desc: 'variation, tone-shift...', required: true },
                            { name: 'feedback', desc: 'Guidance for AI', required: false },
                        ]}
                        response={{
                            success: true,
                            mutations: [
                                { id: "uuid-1", caption: "Variation 1..." },
                                { id: "uuid-2", caption: "Variation 2..." }
                            ]
                        }}
                    />
                </Stack>
            </Container>
        </div>
    );
};

export default ApiDocs;
