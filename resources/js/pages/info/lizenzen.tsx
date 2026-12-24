import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import InfoLayout, { TEXT_LINK } from '@/layouts/info-layout';

type Item = {
    name: string;
    group: string;
    use: string;
    license: string;
    url: string | null;
};

export default function Licenses({
    groups,
    items,
}: {
    groups: Record<string, string>;
    items: Item[];
}) {
    return (
        <InfoLayout
            title="Lizenzen"
            lead="Software Dritter, mit der dieses Programm läuft oder entwickelt wird. Vielen Dank an alle, die sie pflegen."
        >
            {Object.entries(groups).map(([group, title]) => {
                const list = items.filter((item) => item.group === group);

                return list.length > 0 ? (
                    <section
                        key={group}
                        aria-labelledby={`gruppe-${group}`}
                        className="flex flex-col gap-3"
                    >
                        <h2
                            id={`gruppe-${group}`}
                            className="text-lg font-semibold"
                        >
                            {title}
                        </h2>
                        <Table scrollLabel={`Tabelle: ${title}`}>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Name</TableHead>
                                    <TableHead>Wofür</TableHead>
                                    <TableHead>Lizenz</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {list.map((item) => (
                                    <TableRow key={item.name}>
                                        <TableCell className="font-medium">
                                            {item.url ? (
                                                <a
                                                    href={item.url}
                                                    className={TEXT_LINK}
                                                >
                                                    {item.name}
                                                </a>
                                            ) : (
                                                item.name
                                            )}
                                        </TableCell>
                                        <TableCell>{item.use}</TableCell>
                                        <TableCell>{item.license}</TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </section>
                ) : null;
            })}
        </InfoLayout>
    );
}
